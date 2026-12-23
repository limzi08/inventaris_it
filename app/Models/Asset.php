<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\{Auth, DB};

class Asset extends Model
{
    use SoftDeletes;

    const STATUSES = [
        'tersedia' => 'Tersedia', 'dipakai' => 'Dipakai', 'diservis' => 'Diservis',
        'rusak' => 'Rusak', 'dihapuskan' => 'Dihapuskan',
    ];

    protected $guarded = ['id'];
    protected $casts = [
        'specs' => 'array', 'purchase_date' => 'date',
        'warranty_until' => 'date', 'next_maintenance_at' => 'date',
    ];

    public function category() { return $this->belongsTo(Category::class); }
    public function location() { return $this->belongsTo(Location::class); }
    public function assignments() { return $this->hasMany(AssetAssignment::class); }
    public function activeAssignment() { return $this->hasOne(AssetAssignment::class)->whereNull('returned_at'); }
    public function services() { return $this->hasMany(ServiceRecord::class); }
    public function logs() { return $this->hasMany(ActivityLog::class); }

    // Dijalankan otomatis oleh Laravel saat data dibuat, diubah, atau diarsipkan
    protected static function booted(): void
    {
        static::creating(function (Asset $a) {
            $category = Category::findOrFail($a->category_id);
            $prefix = 'IT-' . $category->code . '-' . now()->year . '-';
            $last = static::withTrashed()->where('asset_code', 'like', $prefix . '%')->max('asset_code');
            $number = $last ? (int) Str::afterLast($last, '-') + 1 : 1;

            $a->asset_code = $prefix . str_pad($number, 4, '0', STR_PAD_LEFT);
            $a->uuid = (string) Str::uuid();
            $a->status ??= 'tersedia';
            if ($category->maintenance_interval_days) {
                $a->next_maintenance_at ??= now()->addDays($category->maintenance_interval_days);
            }
        });

        static::created(fn (Asset $a) => $a->catat('dibuat', $a->getAttributes()));
        static::updated(fn (Asset $a) => $a->catat('diubah', $a->getChanges()));

        static::deleting(function (Asset $a) {
            if ($a->activeAssignment()->exists() || $a->status === 'diservis') {
                throw new DomainException('Kembalikan perangkat atau selesaikan servis dulu.');
            }
            $a->status = 'dihapuskan';
            $a->saveQuietly();
            $a->catat('diarsipkan', []);
        });
    }

    public function catat(string $event, array $changes): void
{
    $this->logs()->create([
        'user_id' => Auth::id(),
        'event' => $event,
        'changes' => $changes,
    ]);
}

    // Kunci baris di database agar dua orang tidak memproses perangkat yang sama bersamaan
    private function dalamKunci(callable $aksi): void
    {
        DB::transaction(fn () => $aksi(static::lockForUpdate()->findOrFail($this->id)));
        $this->refresh();
    }

    public function serahkan(int $userId, ?string $kondisi = null, ?string $catatan = null): void
    {
        $this->dalamKunci(function (Asset $a) use ($userId, $kondisi, $catatan) {
            if (in_array($a->status, ['diservis', 'rusak', 'dihapuskan'])) {
                throw new DomainException('Perangkat ini tidak bisa diserahkan.');
            }
            if ($a->activeAssignment()->exists()) {
                throw new DomainException('Perangkat masih dipakai orang lain.');
            }
            $a->assignments()->create([
                'user_id' => $userId, 'assigned_at' => now(),
                'condition_out' => $kondisi, 'note' => $catatan,
            ]);
            $a->update(['status' => 'dipakai']);
        });
    }

    public function kembalikan(?string $kondisi = null): void
    {
        $this->dalamKunci(function (Asset $a) use ($kondisi) {
            $aktif = $a->activeAssignment()->first();
            if (! $aktif) {
                throw new DomainException('Tidak ada serah terima aktif.');
            }
            $aktif->update(['returned_at' => now(), 'condition_in' => $kondisi]);
            if ($a->status === 'dipakai') {
                $a->update(['status' => 'tersedia']);
            }
        });
    }

    public function bukaServis(int $technicianId, string $type, ?string $problem): void
    {
        $this->dalamKunci(function (Asset $a) use ($technicianId, $type, $problem) {
            if (in_array($a->status, ['diservis', 'dihapuskan'])) {
                throw new DomainException('Servis tidak bisa dibuka.');
            }
            $a->services()->create([
                'technician_id' => $technicianId, 'type' => $type,
                'problem' => $problem, 'started_at' => now(),
            ]);
            $a->update(['status' => 'diservis']);
        });
    }

    public function tutupServis(string $result, string $action, float $cost = 0, ?string $vendor = null): void
    {
        $this->dalamKunci(function (Asset $a) use ($result, $action, $cost, $vendor) {
            $servis = $a->services()->whereNull('finished_at')->first();
            if (! $servis) {
                throw new DomainException('Tidak ada servis yang terbuka.');
            }
            $servis->update(compact('result', 'action', 'cost', 'vendor') + ['finished_at' => now()]);

            $status = $result === 'rusak' ? 'rusak'
                : ($a->activeAssignment()->exists() ? 'dipakai' : 'tersedia');
            $data = ['status' => $status];

            $interval = $a->category->maintenance_interval_days;
            if ($servis->type === 'rutin' && $result === 'baik' && $interval) {
                $data['next_maintenance_at'] = now()->addDays($interval);
            }
            $a->update($data);
        });
    }
}