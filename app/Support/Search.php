<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Search
{
    /**
     * Apply FULLTEXT when available (MySQL/MariaDB), otherwise LIKE fallback.
     * Phone is always matched with LIKE (it is not in the FULLTEXT index).
     *
     * @param  list<string>  $columns
     */
    public static function apply(Builder $query, string $term, array $columns = ['name', 'email', 'username']): Builder
    {
        $term = trim($term);
        if ($term === '') {
            return $query;
        }

        $driver = DB::getDriverName();
        $table = $query->getModel()->getTable();
        $supportsFullText = in_array($driver, ['mysql', 'mariadb'], true)
            && Schema::hasTable($table);

        $like = '%'.$term.'%';
        $matchPhone = ! in_array('phone', $columns, true)
            && Schema::hasColumn($table, 'phone');

        return $query->where(function (Builder $group) use ($columns, $like, $term, $supportsFullText, $matchPhone) {
            $matchedFullText = false;

            if ($supportsFullText) {
                try {
                    $group->whereFullText($columns, $term);
                    $matchedFullText = true;
                } catch (\Throwable) {
                    // Fall through to LIKE when index is missing.
                }
            }

            if (! $matchedFullText) {
                foreach ($columns as $i => $column) {
                    $method = $i === 0 ? 'where' : 'orWhere';
                    if ($column === 'username') {
                        $group->{$method}($column, 'like', $term.'%');
                    } else {
                        $group->{$method}($column, 'like', $like);
                    }
                }
            }

            if ($matchPhone) {
                $group->orWhere('phone', 'like', $like);
            }
        });
    }
}
