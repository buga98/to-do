<?php
// app/helpers/TimesheetCalculator.php

class TimesheetCalculator
{
    // Postavi osnovna pravila za izračun
    const REDOVNO_RADNO_VRIJEME_H = 8.0; // 8 sati dnevno

    /**
     * Glavna funkcija za izračun radnih i prekovremenih sati na temelju unosa.
     * @param array $data Podaci iz TimesheetController-a: datum, vrijeme_od, vrijeme_do, pauza_min
     * @return array Vraća: radni_sati_neto, prekovremeni, status
     */
    public static function calculateHours(array $data): array
    {
        $datum      = $data['datum'];
        $pauzaMin   = (int)($data['pauza_min'] ?? 0);
        
        $vrijemeOdStr = $data['vrijeme_od']; // H:i:s
        $vrijemeDoStr = $data['vrijeme_do']; // H:i:s
        
        // =========================================================
        // 1. IZRAČUN UTROŠENOG VREMENA (Rješavanje prijelaza preko ponoći)
        // =========================================================
        try {
            $start = new DateTime($datum . ' ' . $vrijemeOdStr);
            $end   = new DateTime($datum . ' ' . $vrijemeDoStr);

            // Ako je Vrijeme Do ranije od Vrijeme Od, znači da se radi o smjeni preko ponoći.
            if ($end < $start) {
                $end->modify('+1 day');
            }

            $interval = $start->diff($end);
            
            // Ukupno utrošeno vrijeme u minutama
            $totalMinutes = ($interval->h * 60) + $interval->i + $interval->s / 60;

        } catch (Exception $e) {
             // U slučaju greške kod datuma/vremena, vrati nule.
             return [
                'radni_sati_neto'   => 0.00,
                'prekovremeni'      => 0.00,
                'status'            => 'GRESKA',
            ];
        }

        // Neto radno vrijeme u minutama (umanjeno za pauzu)
        $netoMinutes = $totalMinutes - $pauzaMin;

        // Neto radni sati
        $netoRadniSati = $netoMinutes / 60;
        
        // =========================================================
        // 2. ODREĐIVANJE REDOVNIH I PREKOVREMENIH SATI
        // =========================================================
        $redovniSati = 0.00;
        $prekovremeniSati = 0.00;
        $planiraniSati = self::REDOVNO_RADNO_VRIJEME_H; // 8.0 sati

        if ($netoRadniSati > $planiraniSati) {
            // Ako je odrađeno više od 8 sati, razlika ide u prekovremene
            $redovniSati = $planiraniSati;
            $prekovremeniSati = $netoRadniSati - $planiraniSati;
        } else {
            // Ako je odrađeno 8 ili manje sati, sve je redovni rad
            $redovniSati = $netoRadniSati;
        }

        // status je inicijalno UNOS, jer ga Manager treba odobriti
        $status = 'UNOS';

        return [
            'radni_sati_neto'   => round($redovniSati, 2),
            'prekovremeni'      => round($prekovremeniSati, 2),
            'status'            => $status,
        ];
    }
}