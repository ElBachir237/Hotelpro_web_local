<?php

namespace App\Modules\Maintenance\Models;

use App\Models\Hotel;
use App\Models\Panne;
use App\Models\PanneCategory;
use App\Models\PanneType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceArea extends Model
{
    protected $table = 'maintenance_areas';

    // Catégories alignées sur la Spec v2.0
    public const CATEGORY_RESTAURATION = 'restauration';
    public const CATEGORY_LOISIRS = 'loisirs';
    public const CATEGORY_TECHNIQUE = 'technique';
    public const CATEGORY_COMMUN = 'commun';
    public const CATEGORY_SECURITE = 'securité';
    public const CATEGORY_ADMINISTRATIF = 'administratif';
    public const CATEGORY_INFRASTRUCTURE = 'infrastructure';

    public const CATEGORIES = [
        self::CATEGORY_RESTAURATION => 'Restauration',
        self::CATEGORY_LOISIRS => 'Loisirs & Bien-être',
        self::CATEGORY_TECHNIQUE => 'Technique',
        self::CATEGORY_COMMUN => 'Commun',
        self::CATEGORY_SECURITE => 'Sécurité',
        self::CATEGORY_ADMINISTRATIF => 'Administratif',
        self::CATEGORY_INFRASTRUCTURE => 'Infrastructure',
    ];

    public const STATE_NORMAL = 'normal';
    public const STATE_ISSUE = 'issue';
    public const STATE_MAINTENANCE = 'maintenance';
    public const STATE_OUT_OF_SERVICE = 'out_of_service';

    protected $fillable = [
        'hotel_id',
        'code',
        'category',
        'name',
        'floor',
        'building',
        'zone',
        'description',
        'photo_path',
        'technical_state',
        'is_active',
        'display_order',
        'notes',
        'panne_category_id',
        'panne_type_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'display_order' => 'integer',
    ];

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function pannes(): HasMany
    {
        return $this->hasMany(Panne::class, 'maintenance_area_id');
    }

    public function panneCategory(): BelongsTo
    {
        return $this->belongsTo(PanneCategory::class, 'panne_category_id');
    }

    public function panneType(): BelongsTo
    {
        return $this->belongsTo(PanneType::class, 'panne_type_id');
    }

    public static function getCategoryLabel(string $category): string
    {
        return self::CATEGORIES[$category] ?? $category;
    }

    /**
     * Recalcule l'état technique de l'espace selon la priorité des pannes ouvertes.
     * Priorité : out_of_service > maintenance > issue > normal
     */
    public function recalculateTechnicalState(): void
    {
        // Si l'état a été forcé en Hors Service par l'admin, on le respecte
        if ($this->technical_state === self::STATE_OUT_OF_SERVICE) {
            return;
        }

        $activePannes = $this->pannes()->whereIn('status', [Panne::STATUS_SIGNALEE, Panne::STATUS_EN_COURS])->get();

        if ($activePannes->isEmpty()) {
            $this->update(['technical_state' => self::STATE_NORMAL]);
            return;
        }

        $hasInMaintenance = $activePannes->contains('status', Panne::STATUS_EN_COURS);
        
        if ($hasInMaintenance) {
            $this->update(['technical_state' => self::STATE_MAINTENANCE]);
        } else {
            $this->update(['technical_state' => self::STATE_ISSUE]);
        }
    }
}
