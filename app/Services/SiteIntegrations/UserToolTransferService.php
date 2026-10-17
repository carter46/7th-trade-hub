<?php

namespace App\Services\SiteIntegrations;

use App\Models\DomainConnection;
use App\Models\DomainRegistration;
use App\Models\SiteLaunchToken;
use App\Models\User;
use App\Models\UserTool;
use App\Modules\Admin\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Moves a purchased tool to another user. Only ownership changes: the site integration
 * (integration ID, client ID, secrets, webhook URL, connection status), site settings,
 * credentials, live chat, expiry and domain values are never modified, and the merchant
 * site is never called.
 */
class UserToolTransferService
{
    public const AUDIT_ACTION = 'user_tool.ownership_transferred';

    public function __construct(
        private AuditLogService $audit,
    ) {}

    public function transfer(UserTool $tool, User $newOwner, User $admin, ?string $note = null, ?string $ip = null): UserTool
    {
        if ($newOwner->isAnonymized() || ! $newOwner->hasRole('user') || $newOwner->hasRole('admin')) {
            throw new InvalidArgumentException('The new owner must be an active customer account (not an admin).');
        }

        return DB::transaction(function () use ($tool, $newOwner, $admin, $note, $ip) {
            /** @var UserTool $locked */
            $locked = UserTool::query()->whereKey($tool->id)->lockForUpdate()->with('product')->firstOrFail();
            $previousOwnerId = (int) $locked->user_id;

            if ($previousOwnerId === (int) $newOwner->id) {
                throw new InvalidArgumentException('This product is already owned by '.$newOwner->email.'.');
            }

            $previousSequence = (int) $locked->instance_sequence;
            $previousDisplayName = $locked->display_name;

            $sequence = (int) UserTool::query()
                ->where('user_id', $newOwner->id)
                ->where('platform_product_id', $locked->platform_product_id)
                ->count() + 1;
            $title = (string) ($locked->product?->title ?? $locked->display_name ?? 'Service');

            $locked->update([
                'user_id' => $newOwner->id,
                'instance_sequence' => $sequence,
                'display_name' => $sequence > 1 ? $title.' #'.$sequence : $title,
            ]);

            $connectionIds = DomainConnection::query()
                ->where('user_id', $previousOwnerId)
                ->where(function ($q) use ($locked) {
                    $q->where('user_tool_id', $locked->id);
                    if ($locked->order_item_id) {
                        $q->orWhere('order_item_id', $locked->order_item_id);
                    }
                })
                ->pluck('id')
                ->all();
            if ($connectionIds !== []) {
                DomainConnection::query()->whereIn('id', $connectionIds)->update(['user_id' => $newOwner->id]);
            }

            $registration = $this->bundledRegistration($locked);
            $registrationId = null;
            if ($registration && $registration->ownerId() === $previousOwnerId) {
                $registration->update(['owner_user_id' => $newOwner->id]);
                $registrationId = (int) $registration->id;
            }

            $revokedTokens = SiteLaunchToken::query()
                ->where('user_tool_id', $locked->id)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now()]);

            $this->audit->log($admin->id, self::AUDIT_ACTION, $locked, [
                'user_id' => $previousOwnerId,
                'instance_sequence' => $previousSequence,
                'display_name' => $previousDisplayName,
            ], [
                'user_id' => (int) $newOwner->id,
                'instance_sequence' => $sequence,
                'display_name' => $locked->display_name,
                'note' => filled($note) ? mb_substr(strip_tags((string) $note), 0, 500) : null,
                'domain_connection_ids' => $connectionIds,
                'domain_registration_id' => $registrationId,
                'revoked_launch_tokens' => $revokedTokens,
            ], $ip, ['module' => 'site_integrations']);

            return $locked->fresh(['product', 'integration', 'domainConnection']);
        });
    }

    /**
     * The purchased domain bought together with this tool, if any. Never guesses between
     * several domains on the same order: it needs a domain-name match or a single candidate.
     */
    public function bundledRegistration(UserTool $tool): ?DomainRegistration
    {
        if ($tool->order_item_id) {
            $registration = DomainRegistration::query()
                ->where('order_item_id', $tool->order_item_id)
                ->orderByDesc('id')
                ->first();
            if ($registration) {
                return $registration;
            }
        }

        if (! $tool->order_id) {
            return null;
        }

        $tool->loadMissing('orderItem');
        $websiteFqdn = strtolower((string) ($tool->orderItem?->options['domain_fqdn']
            ?? $tool->orderItem?->options['domain_name']
            ?? ''));

        $query = DomainRegistration::query()
            ->where('order_id', $tool->order_id)
            ->orderByDesc('id');

        if ($websiteFqdn !== '') {
            $match = (clone $query)->whereRaw('LOWER(fqdn) = ?', [$websiteFqdn])->first();
            if ($match) {
                return $match;
            }
        }

        $candidates = $query->limit(2)->get();

        return $candidates->count() === 1 ? $candidates->first() : null;
    }
}
