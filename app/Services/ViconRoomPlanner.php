<?php

namespace App\Services;

/**
 * Perencana kebutuhan ruang Video Conference (brand-neutral).
 *
 * Semua angka berasal dari ukuran ruangan dan jumlah kursi, lalu diterjemahkan
 * menjadi kebutuhan perangkat generik: kelas kamera, jumlah mikrofon, ukuran
 * layar, speaker, appliance, jaringan, dan aksesori pemasangan. Tidak ada
 * merek atau harga di sini supaya hasilnya bisa dipakai untuk semua produk
 * video conference.
 */
class ViconRoomPlanner
{
    /** Batas ukuran layar standar 16:9 yang umum tersedia. */
    private const DISPLAY_SIZES = [43, 50, 55, 65, 75, 86, 98, 110];

    public static function roomTypes(): array
    {
        return [
            'phone_booth' => __('Phone Booth'),
            'huddle' => __('Huddle Room'),
            'small' => __('Small Room'),
            'medium' => __('Medium Room'),
            'large' => __('Large Room'),
            'alternative' => __('Alternative'),
        ];
    }

    /**
     * Ukuran standar per jenis ruangan. Halaman configurator memakai ukuran
     * ini supaya teknisi tidak perlu mengisi panjang dan lebar manual.
     *
     * @return array<string, array{length: int, width: int, seats: int}>
     */
    public static function roomSizes(): array
    {
        return [
            'phone_booth' => ['length' => 2, 'width' => 2, 'seats' => 2],
            'huddle' => ['length' => 3, 'width' => 3, 'seats' => 4],
            'small' => ['length' => 5, 'width' => 4, 'seats' => 6],
            'medium' => ['length' => 7, 'width' => 5, 'seats' => 12],
            'large' => ['length' => 9, 'width' => 6, 'seats' => 20],
            'alternative' => ['length' => 12, 'width' => 8, 'seats' => 24],
        ];
    }

    /** Warna dinding untuk ilustrasi 3D, berbeda per jenis ruangan. */
    public static function roomColors(): array
    {
        return [
            'phone_booth' => '#0f766e',
            'huddle' => '#15803d',
            'small' => '#1d4ed8',
            'medium' => '#92400e',
            'large' => '#475569',
            'alternative' => '#6d28d9',
        ];
    }

    /** Label kapasitas yang tampil di kartu pilihan ruangan. */
    public static function roomCapacities(): array
    {
        return [
            'phone_booth' => __('Up to 2'),
            'huddle' => __('Up to 4'),
            'small' => __('Up to 6'),
            'medium' => __('Up to 12'),
            'large' => __('Up to 20'),
            'alternative' => __('More than 20'),
        ];
    }

    public static function usages(): array
    {
        return [
            'everyone' => __('Everyone on camera'),
            'presenter' => __('Presenter or content focus'),
            'hybrid' => __('Mixed discussion and content'),
        ];
    }

    public static function platforms(): array
    {
        return [
            'teams' => __('Microsoft Teams Rooms'),
            'zoom' => __('Zoom Rooms'),
            'google' => __('Google Meet Rooms'),
            'byod' => __('BYOD (laptop via USB-C)'),
            'other' => __('Other / platform-neutral'),
        ];
    }

    /** Pilihan jenis perangkat kamera dan audio. */
    public static function deviceTypes(): array
    {
        return [
            'auto' => __('Automatic (follows room size)'),
            'bar' => __('All-in-one video bar'),
            'separate' => __('PTZ camera + separate mic & speaker'),
        ];
    }

    public static function rules(): array
    {
        return [
            'room_type' => 'required|in:'.implode(',', array_keys(self::roomTypes())),
            'length_m' => 'nullable|numeric|min:2|max:40',
            'width_m' => 'nullable|numeric|min:2|max:30',
            'ceiling_m' => 'nullable|numeric|min:2.2|max:6',
            'seats' => 'nullable|integer|min:1|max:100',
            'usage' => 'required|in:'.implode(',', array_keys(self::usages())),
            'platform' => 'required|in:'.implode(',', array_keys(self::platforms())),
            'device_type' => 'nullable|in:'.implode(',', array_keys(self::deviceTypes())),
            'content_sharing' => 'nullable|boolean',
            'dual_display' => 'nullable|boolean',
        ];
    }

    /**
     * @param  array<string, mixed>  $input  Data yang sudah lolos rules().
     * @return array<string, mixed>
     */
    public function plan(array $input): array
    {
        $sizes = self::roomSizes();
        $defaultSize = $sizes[$input['room_type']] ?? $sizes['small'];

        $length = isset($input['length_m']) && $input['length_m'] !== null
            ? round((float) $input['length_m'], 1)
            : (float) $defaultSize['length'];
        $width = isset($input['width_m']) && $input['width_m'] !== null
            ? round((float) $input['width_m'], 1)
            : (float) $defaultSize['width'];
        $ceiling = isset($input['ceiling_m']) && $input['ceiling_m'] !== null
            ? round((float) $input['ceiling_m'], 1)
            : null;
        $seats = isset($input['seats']) && $input['seats'] !== null
            ? (int) $input['seats']
            : (int) $defaultSize['seats'];
        $area = round($length * $width, 1);
        $contentSharing = (bool) ($input['content_sharing'] ?? false);
        $dualDisplay = (bool) ($input['dual_display'] ?? false);
        $roomType = $input['room_type'];
        $usage = $input['usage'];
        $platform = $input['platform'];
        $device = $input['device_type'] ?? 'auto';

        $roomLabels = self::roomTypes();
        $usageLabels = self::usages();
        $platformLabels = self::platforms();
        $deviceLabels = self::deviceTypes();

        // ---- Layar -------------------------------------------------------
        // Aturan jarak pandang: tinggi gambar = jarak penonton terjauh / 6
        // bila ruangan dipakai berbagi konten (teks), / 8 bila hanya diskusi.
        $ratio = $contentSharing ? 6 : 8;
        $imageHeightM = $length / $ratio;
        $rawDiagonalIn = ($imageHeightM * 2.039) / 0.0254;

        $displayIn = 110;
        foreach (self::DISPLAY_SIZES as $size) {
            if ($size >= $rawDiagonalIn) {
                $displayIn = $size;
                break;
            }
        }

        $displayQty = $dualDisplay ? 2 : 1;
        $displayNote = null;
        if ($rawDiagonalIn > 110) {
            $displayNote = __('The room is long for one screen. Add a second display or a projector so the back row stays readable.');
        }
        if ($dualDisplay) {
            $displayNote = trim(($displayNote ? $displayNote.' ' : '').__('Two screens: one for people, one for shared content.'));
        }

        // ---- Kamera ------------------------------------------------------
        // Pilihan perangkat: "auto" ikut ukuran ruangan, sedangkan "bar" dan
        // "separate" dipaksa sesuai pilihan user. Ruangan yang terlalu besar
        // untuk video bar tetap dihitung, tapi diberi catatan keterbatasan.
        $barFits = $seats <= 6 && $length <= 6;
        $presenterCamQty = 0;
        $audienceCamQty = 0;
        if ($device === 'bar' || ($device === 'auto' && $barFits)) {
            $cameraType = __('All-in-one video bar (4K, wide angle)');
            $cameraClass = 'bar';
        } elseif ($seats <= 12 && $length <= 9) {
            $cameraType = __('PTZ camera (4K, 5x zoom or better)');
            $cameraClass = 'ptz';
        } else {
            $cameraType = __('PTZ camera (4K, 12x zoom or better)');
            $cameraClass = 'ptz-long';
        }

        $deviceNote = null;
        if ($device === 'bar' && ! $barFits) {
            $deviceNote = __('An all-in-one video bar is meant for rooms up to about 6 seats. This room is larger, so expect limited camera and audio coverage, or switch to a PTZ camera with a separate microphone and speaker.');
        } elseif ($device === 'separate' && $barFits) {
            $deviceNote = __('This room is still small enough for one all-in-one video bar. Separate PTZ camera, microphone, and speaker give more headroom but add more devices and cabling.');
        }

        $cameraNote = null;
        if ($usage === 'presenter' && $roomType !== 'huddle') {
            $presenterCamQty = 1;
            $cameraNote = __('A second camera is added for the presenter, whiteboard, or table content.');
        }
        if ($usage === 'everyone' && in_array($roomType, ['large', 'alternative'], true)) {
            $audienceCamQty = 1;
            $cameraNote = trim(($cameraNote ? $cameraNote.' ' : '').__('A second camera covers the audience from the back of the room.'));
        }
        $cameraQty = 1 + $presenterCamQty + $audienceCamQty;

        // ---- Audio -------------------------------------------------------
        $usesBarAudio = $cameraClass === 'bar';
        if ($usesBarAudio) {
            $micType = __('Built-in microphone and speaker (video bar)');
            $micQty = 0;
            $speakerQty = 0;
            $audioNote = $barFits
                ? __('The video bar already covers a small room. Add a table mic only if the table is longer than 4 metres.')
                : __('The video bar handles its own microphone and speaker. In a room this size, check that the far seats are still heard.');
        } elseif ($area > 55 || $roomType === 'alternative') {
            $micType = __('Ceiling microphone array (auto-mix)');
            $micQty = min(4, max(1, (int) ceil($area / 60)));
            $speakerQty = min(4, max(1, (int) ceil($area / 40)));
            $audioNote = __('Ceiling arrays suit large or flexible rooms where table microphones would be in the way. Check the ceiling height and cable path.');
        } else {
            $micType = __('Table microphone pod');
            $micQty = min(4, max(1, (int) ceil($area / 25)));
            $speakerQty = min(4, max(1, (int) ceil($area / 40)));
            $audioNote = __('One table microphone covers around 25 m². Keep pods within reach of the seats and away from air vents.');
        }
        if ($dualDisplay) {
            $speakerQty = max($speakerQty, 2);
        }

        // ---- Komputer / platform ----------------------------------------
        $applianceQty = 0;
        $controllerQty = 0;
        $hubQty = 0;
        $hdmiQty = 0;

        if ($platform === 'byod') {
            $hubQty = 1;
            $hdmiQty = 1;
            $computeNote = __('Bring your own laptop: one USB-C room hub connects the camera, audio, display, and network. Add an HDMI input for guest content.');
        } elseif (in_array($platform, ['teams', 'zoom', 'google'], true)) {
            $applianceQty = 1;
            $controllerQty = 1;
            $computeNote = __('A dedicated room appliance keeps the platform signed in and ready, with one touch controller on the table.');
        } else {
            $applianceQty = 1;
            $controllerQty = 1;
            $computeNote = __('A platform-neutral room computer is used. Confirm the meeting app and licence before installation.');
        }

        // ---- Jaringan ----------------------------------------------------
        $bandwidth = 10;
        if ($contentSharing || $dualDisplay) {
            $bandwidth = 15;
        }
        if (in_array($roomType, ['large', 'alternative'], true) || $seats > 14) {
            $bandwidth = 20;
        }
        $networkDrops = in_array($roomType, ['large', 'alternative'], true) ? 2 : 1;
        $networkNote = __('Use a wired Gigabit drop with QoS/VLAN for the room, not Wi-Fi. Reserve at least :mbps Mbps symmetrical for one 1080p call.', ['mbps' => $bandwidth]);

        // ---- BOM ---------------------------------------------------------
        $bom = [];
        $add = function (string $item, int $qty, ?string $note = null) use (&$bom): void {
            if ($qty > 0) {
                $bom[] = ['item' => $item, 'qty' => $qty, 'note' => $note];
            }
        };

        $add(__('Display :size inch (16:9, 4K)', ['size' => $displayIn]), $displayQty, __('Commercial-grade panel with HDMI and display control.'));
        $add(__('Display wall mount'), $displayQty, __('Tilt or fixed mount rated for the panel size.'));
        $add($cameraType, $cameraQty - $presenterCamQty, $cameraNote);
        if ($presenterCamQty > 0) {
            $add(__('Content/whiteboard camera (4K autofocus)'), $presenterCamQty, __('Only needed when the presenter uses a whiteboard or table document camera.'));
        }
        if ($micQty > 0) {
            $add($micType, $micQty, $audioNote);
        }
        if ($speakerQty > 0) {
            $add(__('Speaker (room audio)'), $speakerQty, __('Wall or ceiling mounted, aimed at the seating area.'));
        }
        if ($applianceQty > 0) {
            $add(__('Room compute appliance'), $applianceQty, $computeNote);
        }
        if ($controllerQty > 0) {
            $add(__('Touch controller'), $controllerQty, __('Table or wall dock with charging.'));
        }
        if ($hubQty > 0) {
            $add(__('USB-C room hub'), $hubQty, __('Single cable for laptop video, audio, display, and network.'));
        }
        if ($hdmiQty > 0) {
            $add(__('HDMI input for content'), $hdmiQty, __('Guest laptop or document camera input.'));
        }
        $add(__('Camera mount / bracket'), $cameraQty, __('Wall mount above or below the display, at seated eye level.'));
        $add(__('Cable kit (HDMI, USB, network, power)'), 1, __('Includes cable management for the display wall.'));
        $add(__('Wired network drop'), $networkDrops, __('Terminated at the display wall and tested before handover.'));
        $add(__('Power outlet strip (6 outlets)'), 1, __('Dedicated circuit near the display wall for display, camera, and compute.'));

        // ---- Catatan kesiapan ruangan -----------------------------------
        $notes = [
            __('Mount the display so its centre is about 1.1-1.2 m from the floor, at seated eye level.'),
            __('Do not put seats with a bright window behind them; the camera will expose for the window instead of the faces.'),
            __('Keep the wall behind the display plain and matte so the camera has no glare or pattern.'),
            __('Use a wired network drop at the display wall. Wi-Fi is only for the controller or guest devices.'),
            __('Provide power outlets at the display wall for the display, camera, compute, and speakers.'),
            __('Add carpet, curtains, or acoustic panels on at least one wall to reduce echo in rooms above 40 m².'),
            __('Plan cable trunking from the table to the display wall before installation day.'),
        ];
        if ($ceiling !== null && $ceiling > 3.5 && $micQty > 0 && $micType === __('Ceiling microphone array (auto-mix)')) {
            $notes[] = __('The ceiling is above 3.5 m. Use a pendant mount or a lower ceiling tile for the microphone array.');
        }

        // ---- Ringkasan & spesifikasi ------------------------------------
        $summary = __(':room :length × :width m, :seats seats: :display-inch display, :camera, :platform.', [
            'room' => $roomLabels[$roomType],
            'length' => $length,
            'width' => $width,
            'seats' => $seats,
            'display' => $displayIn,
            'camera' => $cameraType,
            'platform' => $platformLabels[$platform],
        ]);

        $specs = implode("\n", array_filter([
            __('Room').': '.$roomLabels[$roomType].' · '.$length.' × '.$width.' m ('.$area.' m²) · '.$seats.' '.__('seats'),
            __('Ceiling').': '.($ceiling !== null ? $ceiling.' m' : '-'),
            __('Usage').': '.$usageLabels[$usage],
            __('Display').': '.$displayIn.' inch × '.$displayQty,
            __('Camera').': '.$cameraType.' × '.$cameraQty,
            __('Audio').': '.$micType.($micQty > 0 ? ' × '.$micQty : '').($speakerQty > 0 ? ' + '.__('Speaker').' × '.$speakerQty : ''),
            __('Compute').': '.$platformLabels[$platform],
            __('Network').': '.$networkDrops.' '.__('wired drop').', ≥ '.$bandwidth.' Mbps',
        ]));

        return [
            'version' => 1,
            'room' => [
                'type' => $roomType,
                'type_label' => $roomLabels[$roomType],
                'length_m' => $length,
                'width_m' => $width,
                'area_m2' => $area,
                'ceiling_m' => $ceiling,
                'seats' => $seats,
                'view_distance_m' => $length,
                'wall_color' => self::roomColors()[$roomType] ?? '#15803d',
            ],
            'usage' => [
                'key' => $usage,
                'label' => $usageLabels[$usage],
                'content_sharing' => $contentSharing,
                'dual_display' => $dualDisplay,
            ],
            'display' => [
                'size_in' => $displayIn,
                'qty' => $displayQty,
                'note' => $displayNote,
            ],
            'camera' => [
                'type' => $cameraType,
                'qty' => $cameraQty,
                'note' => $cameraNote,
            ],
            'device' => [
                'type' => $device,
                'label' => $deviceLabels[$device],
                'resolved' => $cameraClass === 'bar' ? 'bar' : 'separate',
                'note' => $deviceNote,
            ],
            'audio' => [
                'mic_type' => $micType,
                'mic_qty' => $micQty,
                'speaker_qty' => $speakerQty,
                'note' => $audioNote,
            ],
            'compute' => [
                'platform' => $platform,
                'platform_label' => $platformLabels[$platform],
                'appliance_qty' => $applianceQty,
                'controller_qty' => $controllerQty,
                'hub_qty' => $hubQty,
                'hdmi_qty' => $hdmiQty,
                'note' => $computeNote,
            ],
            'network' => [
                'drops' => $networkDrops,
                'bandwidth_mbps' => $bandwidth,
                'note' => $networkNote,
            ],
            'bom' => $bom,
            'notes' => $notes,
            'summary' => $summary,
            'specs' => $specs,
            'assumption' => __('This is a planning estimate. Display size follows a 6:1 viewing-distance rule for rooms with content sharing; final placement, acoustics, and product choice are confirmed on site.'),
        ];
    }
}
