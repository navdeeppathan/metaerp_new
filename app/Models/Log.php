<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Log extends Model
{
    protected $table = 'logs';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'action',
        'data_id',
        'dataId',
        'date_time',
        'dateTime',
        'history',
        'module',
        'user_id',
        'userId',
    ];

    protected $casts = [
        'date_time' => 'datetime',
    ];

    protected static array $tableColumnsCache = [];

    public static function getTableColumns(): array
    {
        $table = (new static)->getTable();
        if (!isset(static::$tableColumnsCache[$table])) {
            try {
                static::$tableColumnsCache[$table] = \Illuminate\Support\Facades\Schema::getColumnListing($table);
            } catch (\Throwable $e) {
                static::$tableColumnsCache[$table] = [];
            }
        }
        return static::$tableColumnsCache[$table];
    }

    public function save(array $options = [])
    {
        $cols = static::getTableColumns();
        if (!empty($cols)) {
            $colFlip = array_flip($cols);

            $dataIdVal = $this->attributes['data_id'] ?? ($this->attributes['dataId'] ?? null);
            if ($dataIdVal !== null) {
                if (isset($colFlip['data_id'])) $this->attributes['data_id'] = $dataIdVal;
                if (isset($colFlip['dataId'])) $this->attributes['dataId'] = $dataIdVal;
            }

            $dateTimeVal = $this->attributes['date_time'] ?? ($this->attributes['dateTime'] ?? null);
            if ($dateTimeVal !== null) {
                if (isset($colFlip['date_time'])) $this->attributes['date_time'] = $dateTimeVal;
                if (isset($colFlip['dateTime'])) $this->attributes['dateTime'] = $dateTimeVal;
            }

            $userIdVal = $this->attributes['user_id'] ?? ($this->attributes['userId'] ?? null);
            if ($userIdVal !== null) {
                if (isset($colFlip['user_id'])) $this->attributes['user_id'] = $userIdVal;
                if (isset($colFlip['userId'])) $this->attributes['userId'] = $userIdVal;
            }

            if (isset($colFlip['created_at']) && !isset($this->attributes['created_at'])) {
                $this->attributes['created_at'] = now();
            }
            if (isset($colFlip['updated_at']) && !isset($this->attributes['updated_at'])) {
                $this->attributes['updated_at'] = now();
            }

            $this->attributes = array_intersect_key($this->attributes, $colFlip);
        }
        return parent::save($options);
    }

    public function getDataIdAttribute()
    {
        return $this->attributes['data_id'] ?? ($this->attributes['dataId'] ?? null);
    }

    public function setDataIdAttribute($value)
    {
        $this->attributes['data_id'] = $value;
        $this->attributes['dataId'] = $value;
    }

    public function getDateTimeAttribute()
    {
        return $this->attributes['date_time'] ?? ($this->attributes['dateTime'] ?? null);
    }

    public function setDateTimeAttribute($value)
    {
        $this->attributes['date_time'] = $value;
        $this->attributes['dateTime'] = $value;
    }

    public function getUserIdAttribute()
    {
        return $this->attributes['user_id'] ?? ($this->attributes['userId'] ?? null);
    }

    public function setUserIdAttribute($value)
    {
        $this->attributes['user_id'] = $value;
        $this->attributes['userId'] = $value;
    }

    public function setActionAttribute($value)
    {
        $map = [
            'CREATE' => 'CREATED',
            'CREATED' => 'CREATED',
            'UPDATE' => 'UPDATED',
            'UPDATED' => 'UPDATED',
            'EDIT' => 'UPDATED',
            'DELETE' => 'DELETED',
            'DELETED' => 'DELETED',
            'CLOSE' => 'CLOSED',
            'CLOSED' => 'CLOSED',
            'CANCEL' => 'CANCELLED',
            'CANCELLED' => 'CANCELLED',
            'CHANGE_STAGE' => 'CHANGE_STAGE',
            'STAGE_TRANSITION' => 'CHANGE_STAGE',
            'TRANSITION' => 'CHANGE_STAGE',
        ];
        $val = strtoupper(trim((string) $value));
        $this->attributes['action'] = $map[$val] ?? 'CREATED';
    }

    public function setModuleAttribute($value)
    {
        $allowed = [
            'USERS', 'COMPANY', 'CONTACT', 'PRODUCT', 'CONTRACT', 'DASHBOARD',
            'ACCESS_CONTROL', 'CONTRACT_CHANGE_STATE', 'LOG', 'SYSTEM_SETTINGS',
            'COUNTRY', 'OFFER', 'GENERATED_FILE', 'TEMPLATE'
        ];
        $val = strtoupper(trim((string) $value));
        $this->attributes['module'] = in_array($val, $allowed) ? $val : 'CONTRACT';
    }

    public function user()
    {
        $cols = static::getTableColumns();
        $foreignKey = (!empty($cols) && in_array('user_id', $cols)) ? 'user_id' : 'userId';
        return $this->belongsTo(User::class, $foreignKey, 'id');
    }

    public function getReadableHistoryAttribute(): array
    {
        $raw = trim((string) ($this->history ?? ''));
        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            return [$raw];
        }

        $lines = [];
        $updatedFields = [];

        foreach ($decoded as $item) {
            if (is_array($item) && isset($item['field'])) {
                $label = static::formatFieldLabel((string) $item['field']);
                $oldVal = static::formatHistoryValue($item['oldValue'] ?? null);
                $newVal = static::formatHistoryValue($item['newValue'] ?? null);

                if ($oldVal !== '' && $newVal !== '') {
                    $lines[] = "{$label}: changed from \"{$oldVal}\" to \"{$newVal}\"";
                } elseif ($newVal !== '') {
                    $lines[] = "{$label}: set to \"{$newVal}\"";
                } elseif ($oldVal !== '') {
                    $lines[] = "{$label}: cleared (was \"{$oldVal}\")";
                } else {
                    $lines[] = "{$label} updated";
                }
            } elseif (is_string($item) && trim($item) !== '') {
                $label = static::formatFieldLabel($item);
                if (!in_array($label, $updatedFields, true)) {
                    $updatedFields[] = $label;
                }
            }
        }

        if (!empty($updatedFields)) {
            $lines[] = 'Updated fields: ' . implode(', ', $updatedFields);
        }

        return $lines;
    }

    private static function formatFieldLabel(string $field): string
    {
        $special = [
            'vat' => 'VAT',
            'eori' => 'EORI',
            'id' => 'ID',
            'ids' => '',
            'iban' => 'IBAN',
            'swift' => 'SWIFT',
            'url' => 'URL',
        ];

        $parts = array_filter(explode('.', trim($field)));
        $formattedParts = [];

        foreach ($parts as $part) {
            $spaced = preg_replace('/([a-z])([A-Z])/', '$1 $2', str_replace('_', ' ', $part));
            $spaced = preg_replace('/([a-zA-Z])(\d+)/', '$1 $2', $spaced);
            $words = preg_split('/\s+/', trim($spaced));
            $outWords = [];
            foreach ($words as $w) {
                $lower = strtolower($w);
                if (array_key_exists($lower, $special)) {
                    if ($special[$lower] !== '') {
                        $outWords[] = $special[$lower];
                    }
                } else {
                    $outWords[] = ucfirst($lower);
                }
            }
            $label = trim(implode(' ', $outWords));
            if ($label !== '') {
                $formattedParts[] = $label;
            }
        }

        return implode(' › ', $formattedParts) ?: $field;
    }

    private static function formatHistoryValue($val): string
    {
        if ($val === null) {
            return '';
        }
        if (is_bool($val)) {
            return $val ? 'Yes' : 'No';
        }
        if (is_array($val)) {
            return implode(', ', array_map('strval', $val));
        }
        $str = preg_replace('/\s+/', ' ', trim((string) $val));
        if (mb_strlen($str) > 120) {
            return mb_substr($str, 0, 117) . '...';
        }
        return $str;
    }
}
