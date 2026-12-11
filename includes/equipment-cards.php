<?php
/** Cartes du module Partage d'équipements (utilisées au Front et au Back Office). Le HTML des boutons d'action est fourni par la page. */
function eqStatusChip(string $s): string {
    return '<span class="chip st-' . ['Disponible' => 'disponible', 'Loué' => 'loue', 'Maintenance' => 'maintenance'][$s] . '">' . e($s) . '</span>';
}
function eqBookingChip(string $s): string {
    return '<span class="chip ' . ['Confirmée' => 'ok', 'En attente' => 'info', 'Terminée' => 'off', 'Annulée' => 'off'][$s] . '">' . e($s) . '</span>';
}
/** Carte d'un équipement. $showOwner : afficher le propriétaire (Back Office). */
function eqEquipmentCard(array $it, string $actions, bool $showOwner = false): string {
    return '<article class="eq-card eq-item" data-status="' . e($it['status']) . '">'
        . equipmentPhoto($it)
        . '<div class="eq-card-top"><span class="eq-type">' . e((string) $it['type']) . '</span>' . eqStatusChip($it['status']) . '</div>'
        . '<h3>' . e($it['name']) . '</h3>'
        . ($showOwner ? '<p class="eq-owner">Propriétaire : ' . e($it['owner_name']) . '</p>' : '')
        . '<p class="eq-price">' . e(dt($it['daily_rate_dt'])) . ' <small>/ jour</small></p>'
        . '<p class="eq-total-booking">' . (int) $it['total_booking'] . ' réservation(s) · n° ' . (int) $it['id'] . '</p>'
        . '<div class="eq-actions">' . $actions . '</div></article>';
}
/** Carte d'une réservation. $who : ligne « Propriétaire / Locataire » déjà échappée. */
function eqBookingCard(array $b, string $who, string $actions): string {
    return '<article class="eq-card eq-item eq-bk" data-bstatus="' . e($b['status']) . '">'
        . '<div class="eq-card-top"><span class="eq-type">Réservation n° ' . (int) $b['id'] . '</span>' . eqBookingChip($b['status']) . '</div>'
        . '<h3>' . e($b['equipment_name']) . '</h3>'
        . '<p class="eq-owner">' . $who . '</p>'
        . '<p class="eq-dates">Du <strong>' . e($b['start_date']) . '</strong> au <strong>' . e($b['end_date']) . '</strong> · ' . (int) $b['days'] . ' jour(s)</p>'
        . '<p class="eq-price">' . e(dt($b['total'])) . '</p>'
        . '<div class="eq-actions">' . $actions . '</div></article>';
}
