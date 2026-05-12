<?php

namespace App\Http\Controllers\Reception;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\FormConfigService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;

class PoliceSheetController extends Controller
{
    /**
     * Générer et télécharger la fiche de police en PDF
     * ⚠️ UNIQUEMENT pour les réservations VALIDÉES
     */
    public function generate($id)
    {
        $user = Auth::user();
        
        $reservation = Reservation::where('hotel_id', $user->hotel_id)->findOrFail($id);
        
        // ✅ VÉRIFICATION : La fiche de police ne peut être générée QUE si la réservation est validée
        if ($reservation->status !== 'validated' && $reservation->status !== 'checked_in' && $reservation->status !== 'checked_out') {
            return back()->with('error', 'La fiche de police ne peut être générée que pour les enregistrements validés.');
        }
        
        // Charger les relations
        $reservation->load(['hotel', 'room', 'roomType', 'identityDocument', 'signature']);
        
        // Créer le service de configuration pour les champs personnalisés
        $formConfig = new FormConfigService($reservation->hotel);
        
        // Coloriser la signature en bleu pour le PDF
        $signatureBlue = null;
        if ($reservation->signature && $reservation->signature->image_base64) {
            $signatureBlue = $this->colorizeSignature($reservation->signature->image_base64);
        }
        
        $pdf = Pdf::loadView('reception.police-sheet.pdf', compact('reservation', 'formConfig', 'signatureBlue'));
        
        // Configuration du PDF en format A5
        $pdf->setPaper('a5', 'portrait');
        $pdf->setOption('enable-local-file-access', true);
        
        $filename = 'fiche-reservation-' . str_pad($reservation->id, 7, '0', STR_PAD_LEFT) . '-' . now()->format('Y-m-d') . '.pdf';
        
        return $pdf->download($filename);
    }
    
    /**
     * Prévisualiser la fiche de police
     * ⚠️ UNIQUEMENT pour les réservations VALIDÉES
     */
    public function preview($id)
    {
        $user = Auth::user();
        
        $reservation = Reservation::where('hotel_id', $user->hotel_id)->findOrFail($id);
        
        // ✅ VÉRIFICATION : La fiche de police ne peut être prévisualisée QUE si la réservation est validée
        if ($reservation->status !== 'validated' && $reservation->status !== 'checked_in' && $reservation->status !== 'checked_out') {
            return back()->with('error', 'La fiche de police ne peut être prévisualisée que pour les enregistrements validés.');
        }
        
        // Charger les relations
        $reservation->load(['hotel', 'room', 'roomType', 'identityDocument', 'signature']);
        
        // Créer le service de configuration pour les champs personnalisés
        $formConfig = new FormConfigService($reservation->hotel);
        
        // Coloriser aussi pour la preview pour garantir la cohérence
        $signatureBlue = null;
        if ($reservation->signature && $reservation->signature->image_base64) {
            $signatureBlue = $this->colorizeSignature($reservation->signature->image_base64);
        }
        
        return view('reception.police-sheet.preview', compact('reservation', 'formConfig', 'signatureBlue'));
    }
    
    /**
     * Générer plusieurs fiches de police en lot (PDF)
     * ⚠️ UNIQUEMENT pour les réservations VALIDÉES
     */
    public function generateBatch(Request $request)
    {
        $user = Auth::user();
        
        $request->validate([
            'reservation_ids' => 'required|array',
            'reservation_ids.*' => 'exists:reservations,id',
        ]);
        
        // ✅ Récupérer UNIQUEMENT les réservations validées
        $reservations = Reservation::where('hotel_id', $user->hotel_id)
            ->whereIn('id', $request->reservation_ids)
            ->whereIn('status', ['validated', 'checked_in', 'checked_out'])
            ->with(['hotel', 'room', 'roomType', 'identityDocument', 'signature'])
            ->get();
        
        if ($reservations->isEmpty()) {
            return back()->with('error', 'Aucun enregistrement validé sélectionné. Les fiches de police ne peuvent être générées que pour les enregistrements validés.');
        }
        
        // Créer le service de configuration pour les champs personnalisés
        $formConfig = new FormConfigService($user->hotel);
        
        $pdf = Pdf::loadView('reception.police-sheet.pdf-batch', compact('reservations', 'formConfig'));
        
        // Pour le batch, on pourrait aussi coloriser, mais on va d'abord valider sur la fiche unique
        
        $filename = 'fiches-police-' . now()->format('Y-m-d-His') . '.pdf';
        
        return $pdf->download($filename);
    }

    /**
     * Colorise une signature base64 en bleu pour le PDF via GD
     */
    private function colorizeSignature($base64Data)
    {
        try {
            // Nettoyer le préfixe data:image si présent
            if (strpos($base64Data, ',') !== false) {
                $base64Data = explode(',', $base64Data)[1];
            }
            
            $imageData = base64_decode($base64Data);
            if (!$imageData) return null;
            
            $img = imagecreatefromstring($imageData);
            if (!$img) return null;
            
            // Activer la transparence
            imagealphablending($img, false);
            imagesavealpha($img, true);
            
            $width = imagesx($img);
            $height = imagesy($img);
            
            // Couleur Bleue (RGB: 26, 75, 140 - #1a4b8c)
            $blueR = 26; $blueG = 75; $blueB = 140;
            
            // Parcourir chaque pixel pour coloriser les parties sombres (la signature)
            for ($x = 0; $x < $width; $x++) {
                for ($y = 0; $y < $height; $y++) {
                    $rgba = imagecolorat($img, $x, $y);
                    $colors = imagecolorsforindex($img, $rgba);
                    
                    // Si le pixel n'est pas transparent et est assez sombre
                    if ($colors['alpha'] < 127) {
                        // On applique la couleur bleue tout en conservant l'alpha original
                        $newColor = imagecolorallocatealpha($img, $blueR, $blueG, $blueB, $colors['alpha']);
                        imagesetpixel($img, $x, $y, $newColor);
                    }
                }
            }
            
            // Reconvertir en base64
            ob_start();
            imagepng($img);
            $newImageData = ob_get_clean();
            imagedestroy($img);
            
            return 'data:image/png;base64,' . base64_encode($newImageData);
        } catch (\Exception $e) {
            return null;
        }
    }
}
