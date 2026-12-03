<?php

declare(strict_types=1);

namespace App\Data;

/**
 * Temporary fake data for the list page preview. Real data will come from
 * the SQLite import.
 */
final class ListPreviewFixtures
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function regions(): array
    {
        return [
            self::region('riga', 5, [
                self::city('riga', [
                    self::practice(
                        id: 'anna-berzina',
                        name: 'Anna Bērziņa',
                        specialty: 'Ģimenes ārsts',
                        institution: 'Veselības centru apvienība',
                        address: 'Lāčplēša iela 38, Rīga, LV-1011',
                        territory: 'Centra rajons',
                        phones: ['+371 2000 0001', '+371 2000 0002'],
                        emails: ['anna.berzina@example.lv'],
                        patients: 1060,
                        children: 1,
                        hours: self::hours('15:00–20:00', '08:00–13:00', '15:00–20:00', '09:00–14:00', '09:00–14:00'),
                    ),
                    self::practice(
                        id: 'janis-kalnins',
                        name: 'Jānis Kalniņš',
                        specialty: 'Ģimenes ārsts',
                        institution: 'Rīgas veselības centrs',
                        address: 'Brīvības iela 123, Rīga, LV-1012',
                        territory: 'Centra rajons',
                        phones: ['+371 2000 0003'],
                        emails: [],
                        patients: 1520,
                        children: 2,
                        hours: self::hours('08:00–13:00', '13:00–18:00', '08:00–13:00', '13:00–18:00', '08:00–13:00'),
                    ),
                    self::practice(
                        id: 'ilze-ozola',
                        name: 'Ilze Ozola',
                        specialty: 'Ģimenes ārsts',
                        institution: 'Veselības centrs 4',
                        address: 'Duntes iela 5, Rīga, LV-1013',
                        territory: 'Ziemeļu rajons',
                        phones: ['+371 2000 0004', '+371 2000 0005'],
                        emails: ['ilze.ozola@example.lv'],
                        patients: 890,
                        children: 0,
                        hours: self::hours('09:00–14:00', '09:00–14:00', '09:00–14:00', '09:00–14:00', '09:00–14:00'),
                    ),
                    self::practice(
                        id: 'martins-liepa',
                        name: 'Mārtiņš Liepa',
                        specialty: 'Ģimenes ārsts',
                        institution: 'Dziedniecība',
                        address: 'Tallinas iela 83, Rīga, LV-1009',
                        territory: 'Latgales priekšpilsēta',
                        phones: ['+371 2000 0006'],
                        emails: [],
                        patients: 1240,
                        children: 3,
                        hours: self::hours('12:00–18:00', '08:00–14:00', '12:00–18:00', '08:00–14:00', '08:00–14:00'),
                    ),
                    self::practice(
                        id: 'kristine-zarina',
                        name: 'Kristīne Zariņa',
                        specialty: 'Ģimenes ārsts',
                        institution: 'Rīgas 1. slimnīca',
                        address: 'Bruņinieku iela 5, Rīga, LV-1001',
                        territory: 'Centra rajons',
                        phones: ['+371 2000 0007', '+371 2000 0008'],
                        emails: ['kristine.zarina@example.lv'],
                        patients: 640,
                        children: 0,
                        hours: self::hours('08:00–12:00', '14:00–18:00', '08:00–12:00', '14:00–18:00', '08:00–12:00'),
                    ),
                ]),
            ]),
            self::region('kurzeme', 4, [
                self::city('liepaja', [
                    self::practice(
                        id: 'dace-klavina',
                        name: 'Dace Kļaviņa',
                        specialty: 'Ģimenes ārsts',
                        institution: 'Liepājas poliklīnika',
                        address: 'Rīgas iela 8, Liepāja, LV-3401',
                        territory: 'Liepājas pilsēta',
                        phones: ['+371 2000 0011', '+371 2000 0012'],
                        emails: ['dace.klavina@example.lv'],
                        patients: 1105,
                        children: 1,
                        hours: self::hours('08:00–14:00', '08:00–14:00', '08:00–14:00', '08:00–14:00', '08:00–14:00'),
                    ),
                    self::practice(
                        id: 'andris-vitols',
                        name: 'Andris Vītols',
                        specialty: 'Ģimenes ārsts',
                        institution: 'Liepājas veselības centrs',
                        address: 'Kuršu iela 5, Liepāja, LV-3401',
                        territory: 'Liepājas pilsēta',
                        phones: ['+371 2000 0013'],
                        emails: [],
                        patients: 1730,
                        children: 2,
                        hours: self::hours('13:00–19:00', '08:00–13:00', '13:00–19:00', '08:00–13:00', '08:00–13:00'),
                    ),
                    self::practice(
                        id: 'liene-cakste',
                        name: 'Liene Čakste',
                        specialty: 'Ģimenes ārsts',
                        institution: 'Liepājas poliklīnika',
                        address: 'Jelgavas iela 34, Liepāja, LV-3401',
                        territory: 'Liepājas pilsēta',
                        phones: ['+371 2000 0014'],
                        emails: ['liene.cakste@example.lv'],
                        patients: 980,
                        children: 0,
                        hours: self::hours('09:00–15:00', '09:00–15:00', '09:00–15:00', '09:00–15:00', '09:00–15:00'),
                    ),
                ]),
                self::city('kuldiga', [
                    self::practice(
                        id: 'gatis-berzins',
                        name: 'Gatis Bērziņš',
                        specialty: 'Ģimenes ārsts',
                        institution: 'Kuldīgas veselības centrs',
                        address: 'Liepājas iela 12, Kuldīga, LV-3301',
                        territory: 'Kuldīgas novads',
                        phones: ['+371 2000 0015'],
                        emails: [],
                        patients: 720,
                        children: 1,
                        hours: self::hours('08:00–13:00', '13:00–18:00', '08:00–13:00', '13:00–18:00', '08:00–13:00'),
                    ),
                ]),
            ]),
            self::region('zemgale', 3, [
                self::city('jelgava', [
                    self::practice(
                        id: 'liga-petersone',
                        name: 'Līga Pētersone',
                        specialty: 'Ģimenes ārsts',
                        institution: 'Jelgavas poliklīnika',
                        address: 'Lielā iela 11, Jelgava, LV-3001',
                        territory: 'Jelgavas pilsēta',
                        phones: ['+371 2000 0021', '+371 2000 0022'],
                        emails: ['liga.petersone@example.lv'],
                        patients: 1340,
                        children: 2,
                        hours: self::hours('08:00–14:00', '12:00–18:00', '08:00–14:00', '12:00–18:00', '08:00–14:00'),
                    ),
                    self::practice(
                        id: 'raitis-ozols',
                        name: 'Raitis Ozols',
                        specialty: 'Ģimenes ārsts',
                        institution: 'Jelgavas veselības centrs',
                        address: 'Pasta iela 44, Jelgava, LV-3001',
                        territory: 'Jelgavas pilsēta',
                        phones: ['+371 2000 0023'],
                        emails: [],
                        patients: 860,
                        children: 0,
                        hours: self::hours('09:00–14:00', '09:00–14:00', '09:00–14:00', '09:00–14:00', '09:00–14:00'),
                    ),
                ]),
                self::city('bauska', [
                    self::practice(
                        id: 'sanita-berzina',
                        name: 'Sanita Bērziņa',
                        specialty: 'Ģimenes ārsts',
                        institution: 'Bauskas slimnīca',
                        address: 'Uzvaras iela 6, Bauska, LV-3901',
                        territory: 'Bauskas novads',
                        phones: ['+371 2000 0024'],
                        emails: [],
                        patients: 610,
                        children: 1,
                        hours: self::hours('08:00–15:00', '08:00–15:00', '08:00–15:00', '08:00–15:00', '08:00–15:00'),
                    ),
                ]),
            ]),
            self::region('vidzeme', 3, [
                self::city('valmiera', [
                    self::practice(
                        id: 'edgars-liepins',
                        name: 'Edgars Liepiņš',
                        specialty: 'Ģimenes ārsts',
                        institution: 'Vidzemes slimnīca',
                        address: 'Jumaras iela 195, Valmiera, LV-4201',
                        territory: 'Valmieras pilsēta',
                        phones: ['+371 2000 0031', '+371 2000 0032'],
                        emails: ['edgars.liepins@example.lv'],
                        patients: 1480,
                        children: 2,
                        hours: self::hours('08:00–13:00', '13:00–18:00', '08:00–13:00', '13:00–18:00', '08:00–13:00'),
                    ),
                    self::practice(
                        id: 'zane-kalnina',
                        name: 'Zane Kalniņa',
                        specialty: 'Ģimenes ārsts',
                        institution: 'Valmieras veselības centrs',
                        address: 'Rīgas iela 12, Valmiera, LV-4201',
                        territory: 'Valmieras pilsēta',
                        phones: ['+371 2000 0033'],
                        emails: [],
                        patients: 920,
                        children: 0,
                        hours: self::hours('09:00–15:00', '09:00–15:00', '09:00–15:00', '09:00–15:00', '09:00–15:00'),
                    ),
                ]),
                self::city('cesis', [
                    self::practice(
                        id: 'ineta-vanaga',
                        name: 'Ineta Vanaga',
                        specialty: 'Ģimenes ārsts',
                        institution: 'Cēsu klīnika',
                        address: 'Rīgas iela 20, Cēsis, LV-4101',
                        territory: 'Cēsu novads',
                        phones: ['+371 2000 0034'],
                        emails: [],
                        patients: 540,
                        children: 0,
                        hours: self::hours('08:00–14:00', '08:00–14:00', '08:00–14:00', '08:00–14:00', '08:00–14:00'),
                    ),
                ]),
            ]),
            self::region('latgale', 3, [
                self::city('daugavpils', [
                    self::practice(
                        id: 'svetlana-ivanova',
                        name: 'Svetlana Ivanova',
                        specialty: 'Ģimenes ārsts',
                        institution: 'Daugavpils poliklīnika',
                        address: 'Raiņa iela 15, Daugavpils, LV-5401',
                        territory: 'Daugavpils pilsēta',
                        phones: ['+371 2000 0041', '+371 2000 0042'],
                        emails: ['svetlana.ivanova@example.lv'],
                        patients: 1210,
                        children: 1,
                        hours: self::hours('08:00–14:00', '13:00–19:00', '08:00–14:00', '13:00–19:00', '08:00–14:00'),
                    ),
                    self::practice(
                        id: 'pavels-kozlovs',
                        name: 'Pāvels Kozlovs',
                        specialty: 'Ģimenes ārsts',
                        institution: 'Daugavpils veselības centrs',
                        address: 'Viestura iela 8, Daugavpils, LV-5401',
                        territory: 'Daugavpils pilsēta',
                        phones: ['+371 2000 0043'],
                        emails: [],
                        patients: 760,
                        children: 0,
                        hours: self::hours('09:00–15:00', '09:00–15:00', '09:00–15:00', '09:00–15:00', '09:00–15:00'),
                    ),
                ]),
                self::city('rezekne', [
                    self::practice(
                        id: 'olga-petrova',
                        name: 'Olga Petrova',
                        specialty: 'Ģimenes ārsts',
                        institution: 'Rēzeknes slimnīca',
                        address: 'Raiņa iela 23, Rēzekne, LV-4601',
                        territory: 'Rēzeknes pilsēta',
                        phones: ['+371 2000 0044'],
                        emails: [],
                        patients: 680,
                        children: 1,
                        hours: self::hours('08:00–13:00', '13:00–18:00', '08:00–13:00', '13:00–18:00', '08:00–13:00'),
                    ),
                ]),
            ]),
        ];
    }

    /**
     * @param list<array<string, mixed>> $cities
     *
     * @return array<string, mixed>
     */
    private static function region(string $key, int $count, array $cities): array
    {
        return ['key' => $key, 'count' => $count, 'cities' => $cities];
    }

    /**
     * @param list<array<string, mixed>> $practices
     *
     * @return array<string, mixed>
     */
    private static function city(string $key, array $practices): array
    {
        return ['key' => $key, 'practices' => $practices];
    }

    /**
     * @param list<string> $phones
     * @param list<string> $emails
     * @param array<string, string|null> $hours
     *
     * @return array<string, mixed>
     */
    private static function practice(
        string $id,
        string $name,
        string $specialty,
        string $institution,
        string $address,
        string $territory,
        array $phones,
        array $emails,
        int $patients,
        int $children,
        array $hours,
    ): array {
        return [
            'id' => $id,
            'name' => $name,
            'specialty' => $specialty,
            'institution' => $institution,
            'address' => $address,
            'territory' => $territory,
            'phones' => $phones,
            'emails' => $emails,
            'patients' => $patients,
            'children' => $children,
            'hours' => $hours,
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private static function hours(
        string $monday,
        string $tuesday,
        string $wednesday,
        string $thursday,
        string $friday,
        ?string $saturday = null,
        ?string $sunday = null,
    ): array {
        return [
            'mon' => $monday,
            'tue' => $tuesday,
            'wed' => $wednesday,
            'thu' => $thursday,
            'fri' => $friday,
            'sat' => $saturday,
            'sun' => $sunday,
        ];
    }
}
