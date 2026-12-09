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
            'alternative' => __('Alternative / Auditorium'),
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
            'alternative' => '#334155',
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
        $requestedDevice = $input['device_type'] ?? 'auto';
        $ptzEligible = in_array($roomType, ['medium', 'large', 'alternative'], true);
        $device = ! $ptzEligible && $requestedDevice === 'separate'
            ? 'bar'
            : $requestedDevice;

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
        // PTZ hanya direkomendasikan mulai Medium Room. Small room tetap
        // memakai video bar karena jarak kamera ke peserta terlalu dekat.
        if ($device === 'bar' || ($device === 'auto' && ! $ptzEligible)) {
            $cameraType = __('All-in-one video bar (4K, wide angle)');
            $cameraClass = 'bar';
        } elseif ($roomType === 'medium') {
            $cameraType = __('PTZ camera (4K, 12x optical zoom, 70°-80° FOV)');
            $cameraClass = 'ptz-medium';
        } elseif ($roomType === 'large') {
            $cameraType = __('PTZ camera (4K, 12x-20x optical zoom, auto/voice tracking)');
            $cameraClass = 'ptz-large';
        } else {
            $cameraType = __('PTZ camera (4K, 20x-30x optical zoom)');
            $cameraClass = 'ptz-auditorium';
        }

        $deviceNote = null;
        if (! $ptzEligible && $requestedDevice === 'separate') {
            $deviceNote = __('PTZ is not recommended for Phone Booth, Huddle Room, or Small Room because the camera is too close to participants. The recommendation has been changed to an all-in-one video bar.');
        } elseif ($device === 'bar' && $ptzEligible) {
            $deviceNote = __('An all-in-one video bar is intended for small rooms. In this room, camera and audio coverage may be limited; PTZ with separate audio is recommended.');
        }

        $cameraQty = $roomType === 'alternative' && $cameraClass !== 'bar' ? 2 : 1;
        $cameraNote = match ($cameraClass) {
            'ptz-medium' => __('Mount one PTZ camera centered below the main display, 1.2-1.5 m above the floor. Use at least 12x optical zoom and 70°-80° field of view.'),
            'ptz-large' => __('Mount one PTZ camera below the display, or above it with a downward tilt of no more than 15° if the front table is close. Use 12x-20x optical zoom and enable auto/voice tracking with the microphone system.'),
            'ptz-auditorium' => __('Use two PTZ cameras: one at the front for the room and one at the side or rear for the presenter. Use 20x-30x optical zoom and central camera control with saved presets.'),
            default => null,
        };

        // ---- Audio -------------------------------------------------------
        $usesBarAudio = $cameraClass === 'bar';
        $micPlacement = 'table';
        $dspQty = 0;
        $amplifierQty = 0;
        if ($usesBarAudio) {
            $micType = __('Built-in microphone and speaker (video bar)');
            $micQty = 0;
            $speakerQty = 0;
            $audioNote = __('The video bar includes its own microphone and speaker. Confirm that all seats are within its pickup range.');
        } elseif ($roomType === 'alternative') {
            $micType = __('Ceiling microphone array (auto-mix)');
            $micQty = 2;
            $micPlacement = 'ceiling';
            $speakerQty = 4;
            $dspQty = 1;
            $amplifierQty = 1;
            $audioNote = __('Use two ceiling microphone arrays or a planned wireless/table microphone system, plus four to six speakers, an amplifier, and one audio DSP.');
        } elseif ($roomType === 'large') {
            $micType = __('Table microphone pod');
            $micQty = min(3, max(2, (int) ceil($area / 25)));
            $speakerQty = 2;
            $dspQty = 1;
            $audioNote = __('Use two to three table microphones, or one ceiling array, with two to four speakers and one audio DSP. Confirm voice tracking works with the selected microphone system.');
        } else {
            $micType = __('Table microphone pod');
            $micQty = min(2, max(1, (int) ceil($area / 25)));
            $speakerQty = 2;
            $audioNote = __('Place one or two daisy-chained tabletop microphones near the middle of the table, within 2-3 m of participants, with two wall-mounted speakers beside the display.');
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
        $add($cameraType, $cameraQty, $cameraNote);
        if ($micQty > 0) {
            $add($micType, $micQty, $audioNote);
        }
        if ($speakerQty > 0) {
            $speakerItem = match ($roomType) {
                'medium' => __('Wall-mount speaker'),
                'large' => __('Wall/ceiling speaker'),
                'alternative' => __('Ceiling speaker'),
                default => __('Speaker (room audio)'),
            };
            $add($speakerItem, $speakerQty, __('Aim speakers toward the seating area and keep them clear of microphone pickup.'));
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
        if ($cameraClass === 'bar') {
            $add(__('Camera mount / bracket'), $cameraQty, __('Mount the video bar centered below the display.'));
            $add(__('Cable kit (HDMI, USB, network, power)'), 1, __('Includes cable management for the display wall.'));
        } else {
            $mountItem = $roomType === 'alternative'
                ? __('PTZ wall/ceiling mount bracket')
                : __('PTZ wall mount bracket');
            $mountNote = match ($roomType) {
                'alternative' => __('Choose wall or ceiling brackets to suit the room structure.'),
                'large' => __('Use the mounting position described in the camera installation note.'),
                default => __('Center the camera under the display at seated eye level.'),
            };
            $add($mountItem, $cameraQty, $mountNote);
        }

        if ($roomType === 'medium' && $cameraClass !== 'bar') {
            $add(__('HDMI/USB cable (up to 10 m)'), 1, __('Use an extender over Cat6 when the cable run is longer than 10 m.'));
            if ($length > 10) {
                $add(__('HDMI/USB extender over Cat6 when run exceeds 10 m'), 1, __('Optional, only when a direct cable run exceeds 10 m.'));
            }
            $add(__('Power / PoE+ cable'), 1, __('Use the camera power or PoE option supported by the selected model.'));
        } elseif ($roomType === 'large' && $cameraClass !== 'bar') {
            $add(__('Cat6 cable (PoE+ and VISCA over IP)'), 2, __('Use for camera power/control and room network connections.'));
            $add(__('HDMI/SDI cable and extender if required'), 1, __('Select the cable and extender based on the measured run to the equipment rack.'));
            $add(__('Auto/voice tracking setup'), 1, __('Connect camera tracking to the selected microphone system.'));
            $add(__('Audio DSP'), $dspQty, __('Required to process microphone and speaker audio.'));
        } elseif ($roomType === 'alternative' && $cameraClass !== 'bar') {
            $add(__('PTZ joystick controller'), 1, __('Central control for two cameras and saved camera presets.'));
            $add(__('Video switcher / matrix'), 1, __('Combine or switch between both camera feeds.'));
            $add(__('Cat6 cable (PoE+ and VISCA over IP)'), $cameraQty, __('Use for camera power and network control.'));
            $add(__('SDI cable for runs over 15 m'), $cameraQty, __('Recommended for long video runs over 15 m; use an extender where needed.'));
            $add(__('Protective cable conduit'), 1, __('Protect and route cable runs between cameras, displays, and equipment rack.'));
            $add(__('Audio DSP'), $dspQty, __('Mix and process microphone and speaker audio.'));
            $add(__('Power amplifier'), $amplifierQty, __('Drive the room speaker system.'));
        } else {
            $add(__('Cable kit (HDMI, USB, network, power)'), 1, __('Includes cable management for the display wall.'));
        }
        // ---- Catatan kesiapan ruangan -----------------------------------
        $notes = array_values(array_filter([
            $cameraNote,
            $audioNote,
            $networkNote,
        ]));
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
                'mic_placement' => $micPlacement,
                'speaker_qty' => $speakerQty,
                'dsp_qty' => $dspQty,
                'amplifier_qty' => $amplifierQty,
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
