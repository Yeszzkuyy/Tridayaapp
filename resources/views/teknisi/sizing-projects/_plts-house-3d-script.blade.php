{{-- Rumah PLTS 3D. Three.js r180 (MIT) di-vendor di public/vendor/three
     supaya tidak bergantung pada CDN. Bila WebGL tidak tersedia, ilustrasi
     SVG di halaman tetap dipakai sebagai cadangan. --}}
<style>
.plts-house3d{position:relative;width:100%;aspect-ratio:420/300;overflow:hidden;border-radius:16px;background:linear-gradient(165deg,#e0f2fe,#f8fafc)}
.dark .plts-house3d{background:linear-gradient(165deg,#0b1220,#132033)}
.plts-house3d>svg{position:absolute;inset:0;width:100%;height:100%}
.plts-house3d>[data-plts-house-3d]{position:absolute;inset:0}
.plts-house3d canvas{display:block;width:100%;height:100%;touch-action:none;cursor:grab}
</style>
<script type="module">
import * as THREE from '/vendor/three/three.module.min.js';

(function () {
    'use strict';

    if (window.__plts3dBooted) return;
    window.__plts3dBooted = true;

    const instances = new WeakMap();
    const isDark = () => document.documentElement.classList.contains('dark');

    const number = (value, fallback) => {
        const n = Number(value);
        return Number.isFinite(n) ? n : fallback;
    };

    const readData = (el) => ({
        panels: Math.max(0, Math.round(number(el.dataset.panels, 0))),
        batteries: Math.max(0, Math.round(number(el.dataset.batteries, 0))),
        inverters: Math.max(1, Math.round(number(el.dataset.inverters, 1))),
        grid: el.dataset.grid !== '0',
        space: el.dataset.space || 'genteng',
    });

    const palette = () => isDark()
        ? {
            ground: 0x14532d, groundEdge: 0x0f3d22, path: 0x3f3f46, wall: 0xdbeafe, wallShade: 0xbfdbfe,
            roof: 0x9a3412, roofEdge: 0x7c2d12, trim: 0xe2e8f0, glass: 0x0ea5e9,
            door: 0x92400e, panel: 0x1e3a8a, panelLine: 0x60a5fa,
            battery: 0x0f766e, batterySlot: 0x34d399, inverter: 0x2563eb,
            pole: 0x64748b, cable: 0x94a3b8, solar: 0xfacc15,
            concrete: 0x475569, concreteEdge: 0x64748b,
            leaf: 0x15803d, leafDark: 0x166534, sun: 0xfbbf24, sunGlow: 0x78350f,
        }
        : {
            ground: 0x86efac, groundEdge: 0x4ade80, path: 0xd6d3d1, wall: 0xfafaf9, wallShade: 0xf1f5f9,
            roof: 0xb45309, roofEdge: 0x92400e, trim: 0xffffff, glass: 0x38bdf8,
            door: 0x8b5e3c, panel: 0x1d4ed8, panelLine: 0x93c5fd,
            battery: 0x15803d, batterySlot: 0x22c55e, inverter: 0x1d4ed8,
            pole: 0x94a3b8, cable: 0x64748b, solar: 0xffc21a,
            concrete: 0x9ca3af, concreteEdge: 0x6b7280,
            leaf: 0x22c55e, leafDark: 0x15803d, sun: 0xfbbf24, sunGlow: 0xfde68a,
        };

    const disposeGroup = (group) => {
        group.traverse((object) => {
            if (object.geometry) object.geometry.dispose();
            if (object.material) {
                (Array.isArray(object.material) ? object.material : [object.material]).forEach((material) => material.dispose());
            }
        });
        while (group.children.length) group.remove(group.children[0]);
    };

    // Dimensi rumah dalam satuan meter (1 unit = 1 m).
    const HOUSE_W = 6.2;
    const HOUSE_D = 5.0;
    const HOUSE_H = 2.9;
    const ROOF_RISE = 1.6;
    const SLOPE_ANGLE = Math.atan2(ROOF_RISE, HOUSE_D / 2);
    const SLOPE_LEN = Math.hypot(ROOF_RISE, HOUSE_D / 2);

    const createHouse = (el) => {
        const state = readData(el);

        let renderer;
        try {
            renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'low-power' });
        } catch (error) {
            return null;
        }

        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
        renderer.shadowMap.enabled = true;
        renderer.shadowMap.type = THREE.PCFSoftShadowMap;
        renderer.outputColorSpace = THREE.SRGBColorSpace;
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = 1.06;

        el.innerHTML = '';
        el.appendChild(renderer.domElement);

        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(34, 4 / 3, 0.1, 200);
        const group = new THREE.Group();
        scene.add(group);

        const target = new THREE.Vector3(0.2, 1.55, 0.45);
        let theta = 0.62;
        let phi = 1.02;
        let radius = 14;

        const placeCamera = () => {
            const sinPhi = Math.sin(phi);
            camera.position.set(
                target.x + radius * sinPhi * Math.sin(theta),
                target.y + radius * Math.cos(phi),
                target.z + radius * sinPhi * Math.cos(theta),
            );
            camera.lookAt(target);
        };

        let fitRadius = 14;
        const fit = () => {
            const aspect = Math.max(0.6, (el.clientWidth || 420) / (el.clientHeight || 300));
            const fov = THREE.MathUtils.degToRad(camera.fov);
            const vertical = (6.9 / 2) / Math.tan(fov / 2);
            // Rangka panel di halaman butuh ruang lebih lebar dari atap rumah.
            const spread = state.space === 'lahan' ? 17.2 : 12.4;
            const horizontal = (spread / 2) / (Math.tan(fov / 2) * aspect);
            radius = Math.max(vertical, horizontal) * 1.16;
            fitRadius = radius;
            placeCamera();
        };

        const render = () => renderer.render(scene, camera);

        // Tekstur sel panel supaya atap tidak terlihat seperti kotak biru polos.
        const cellCanvas = document.createElement('canvas');
        cellCanvas.width = 128;
        cellCanvas.height = 192;
        const ctx = cellCanvas.getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 128, 192);
        gradient.addColorStop(0, '#2148b8');
        gradient.addColorStop(1, '#0d2461');
        ctx.fillStyle = gradient;
        ctx.fillRect(0, 0, 128, 192);
        ctx.strokeStyle = 'rgba(191,219,254,.5)';
        ctx.lineWidth = 2;
        for (let column = 1; column < 4; column++) {
            ctx.beginPath();
            ctx.moveTo(column * 32, 0);
            ctx.lineTo(column * 32, 192);
            ctx.stroke();
        }
        for (let row = 1; row < 6; row++) {
            ctx.beginPath();
            ctx.moveTo(0, row * 32);
            ctx.lineTo(128, row * 32);
            ctx.stroke();
        }
        ctx.strokeStyle = 'rgba(226,232,240,.8)';
        ctx.lineWidth = 5;
        ctx.strokeRect(2, 2, 124, 188);
        const cellTexture = new THREE.CanvasTexture(cellCanvas);
        cellTexture.colorSpace = THREE.SRGBColorSpace;

        let panelGeometry = null;
        let panelMaterial = null;

        const addPanelArray = (count, rotationX, centerY, centerZ) => {
            if (count <= 0) return;
            const columns = Math.min(6, Math.max(1, count <= 6 ? count : Math.ceil(count / 2)));
            const rows = Math.ceil(count / columns);

            const array = new THREE.Group();
            array.rotation.x = rotationX;
            array.position.set(0, centerY, centerZ);
            group.add(array);

            let placed = 0;
            for (let row = 0; row < rows; row++) {
                for (let column = 0; column < columns; column++) {
                    if (placed >= count) break;

                    const panel = new THREE.Mesh(panelGeometry, panelMaterial);
                    const spreadX = Math.min(0.98, (HOUSE_W - 0.8) / columns);
                    panel.position.set(
                        -((columns - 1) * spreadX) / 2 + column * spreadX,
                        0.1,
                        rows === 1 ? 0 : (row - 0.5) * 1.38,
                    );
                    panel.castShadow = true;
                    array.add(panel);
                    placed++;
                }
            }
        };

        const rebuild = () => {
            const colors = palette();
            disposeGroup(group);

            panelGeometry = new THREE.BoxGeometry(0.84, 0.055, 1.24);
            panelMaterial = new THREE.MeshStandardMaterial({
                map: cellTexture,
                color: 0xffffff,
                roughness: 0.32,
                metalness: 0.28,
            });

            const wallMaterial = new THREE.MeshStandardMaterial({ color: colors.wall, roughness: 0.88, metalness: 0.02 });
            const shadeMaterial = new THREE.MeshStandardMaterial({ color: colors.wallShade, roughness: 0.9, metalness: 0.02 });
            const trimMaterial = new THREE.MeshStandardMaterial({ color: colors.trim, roughness: 0.7, metalness: 0.05 });
            const roofMaterial = new THREE.MeshStandardMaterial({ color: colors.roof, roughness: 0.72, metalness: 0.08 });
            const roofEdgeMaterial = new THREE.MeshStandardMaterial({ color: colors.roofEdge, roughness: 0.7, metalness: 0.08 });
            const glassMaterial = new THREE.MeshStandardMaterial({ color: colors.glass, roughness: 0.18, metalness: 0.45, emissive: colors.glass, emissiveIntensity: 0.12 });
            const doorMaterial = new THREE.MeshStandardMaterial({ color: colors.door, roughness: 0.75, metalness: 0.05 });

            // ---- Tanah ----
            const ground = new THREE.Mesh(
                new THREE.CircleGeometry(13, 56),
                new THREE.MeshStandardMaterial({ color: colors.ground, roughness: 1, metalness: 0 }),
            );
            ground.rotation.x = -Math.PI / 2;
            ground.position.y = -0.02;
            ground.receiveShadow = true;
            group.add(ground);

            const path = new THREE.Mesh(
                new THREE.PlaneGeometry(1.5, 3.2),
                new THREE.MeshStandardMaterial({ color: colors.path, roughness: 1 }),
            );
            path.rotation.x = -Math.PI / 2;
            path.position.set(0.2, 0.005, HOUSE_D / 2 + 1.7);
            path.receiveShadow = true;
            group.add(path);

            // ---- Badan rumah ----
            const plinth = new THREE.Mesh(new THREE.BoxGeometry(HOUSE_W + 0.36, 0.22, HOUSE_D + 0.36), shadeMaterial);
            plinth.position.y = 0.11;
            plinth.castShadow = true;
            plinth.receiveShadow = true;
            group.add(plinth);

            const body = new THREE.Mesh(new THREE.BoxGeometry(HOUSE_W, HOUSE_H, HOUSE_D), wallMaterial);
            body.position.y = HOUSE_H / 2;
            body.castShadow = true;
            body.receiveShadow = true;
            group.add(body);

            const front = HOUSE_D / 2;

            // Pintu.
            const door = new THREE.Mesh(new THREE.BoxGeometry(0.98, 2.02, 0.1), doorMaterial);
            door.position.set(0.55, 1.01, front + 0.02);
            door.castShadow = true;
            group.add(door);

            const doorFrame = new THREE.Mesh(new THREE.BoxGeometry(1.12, 2.14, 0.06), trimMaterial);
            doorFrame.position.set(0.55, 1.07, front + 0.005);
            group.add(doorFrame);

            const handle = new THREE.Mesh(new THREE.SphereGeometry(0.05, 12, 10), trimMaterial);
            handle.position.set(0.98, 1.02, front + 0.09);
            group.add(handle);

            // Jendela kiri dan kanan.
            [[-1.85, 1.06], [2.25, 0.92]].forEach(([x, width]) => {
                const frame = new THREE.Mesh(new THREE.BoxGeometry(width + 0.16, 1.28, 0.06), trimMaterial);
                frame.position.set(x, 1.75, front + 0.005);
                group.add(frame);

                const pane = new THREE.Mesh(new THREE.BoxGeometry(width, 1.12, 0.06), glassMaterial);
                pane.position.set(x, 1.75, front + 0.04);
                group.add(pane);

                const mullionV = new THREE.Mesh(new THREE.BoxGeometry(0.06, 1.12, 0.03), trimMaterial);
                mullionV.position.set(x, 1.75, front + 0.08);
                group.add(mullionV);

                const mullionH = new THREE.Mesh(new THREE.BoxGeometry(width, 0.06, 0.03), trimMaterial);
                mullionH.position.set(x, 1.75, front + 0.08);
                group.add(mullionH);
            });

            // ---- Atap sesuai lokasi pemasangan panel ----
            const space = state.space || 'genteng';
            const flatRoof = space === 'dak';
            const roofPanels = space !== 'lahan';

            if (flatRoof) {
                // Dak beton: atap rumah dibuat datar dengan parapet, panel
                // diletakkan di atasnya seperti instalasi di dak beton.
                const concreteMaterial = new THREE.MeshStandardMaterial({ color: colors.concrete, roughness: 0.9, metalness: 0.02 });
                const concreteEdgeMaterial = new THREE.MeshStandardMaterial({ color: colors.concreteEdge, roughness: 0.82, metalness: 0.04 });

                const slab = new THREE.Mesh(new THREE.BoxGeometry(HOUSE_W + 0.5, 0.2, HOUSE_D + 0.5), concreteMaterial);
                slab.position.set(0, HOUSE_H + 0.1, 0);
                slab.castShadow = true;
                slab.receiveShadow = true;
                group.add(slab);

                const parapetHeight = 0.34;
                const parapetY = HOUSE_H + 0.2 + parapetHeight / 2;
                [1, -1].forEach((side) => {
                    const parapet = new THREE.Mesh(
                        new THREE.BoxGeometry(HOUSE_W + 0.5, parapetHeight, 0.12),
                        concreteEdgeMaterial,
                    );
                    parapet.position.set(0, parapetY, side * (HOUSE_D + 0.5) / 2);
                    group.add(parapet);
                });
                [1, -1].forEach((side) => {
                    const parapet = new THREE.Mesh(
                        new THREE.BoxGeometry(0.12, parapetHeight, HOUSE_D + 0.5),
                        concreteEdgeMaterial,
                    );
                    parapet.position.set(side * (HOUSE_W + 0.5) / 2, parapetY, 0);
                    group.add(parapet);
                });

                if (roofPanels) {
                    addPanelArray(Math.min(state.panels, 18), -0.12, HOUSE_H + 0.36, 0);
                }
            } else {
                // Atap pelana untuk genteng/seng atau saat lokasi belum pasti.
                const slope = new THREE.Mesh(new THREE.BoxGeometry(HOUSE_W + 0.7, 0.14, SLOPE_LEN + 0.26), roofMaterial);
                slope.rotation.x = SLOPE_ANGLE;
                slope.position.set(0, HOUSE_H + ROOF_RISE / 2, HOUSE_D / 4);
                slope.castShadow = true;
                slope.receiveShadow = true;
                group.add(slope);

                const backSlope = slope.clone();
                backSlope.rotation.x = -SLOPE_ANGLE;
                backSlope.position.z = -HOUSE_D / 4;
                group.add(backSlope);

                const ridge = new THREE.Mesh(new THREE.BoxGeometry(HOUSE_W + 0.78, 0.12, 0.16), roofEdgeMaterial);
                ridge.position.set(0, HOUSE_H + ROOF_RISE + 0.04, 0);
                group.add(ridge);

                [1, -1].forEach((side) => {
                    const eave = new THREE.Mesh(new THREE.BoxGeometry(HOUSE_W + 0.8, 0.12, 0.18), roofEdgeMaterial);
                    eave.position.set(0, HOUSE_H - 0.03, side * (HOUSE_D / 2 + 0.06));
                    group.add(eave);
                });

                // Segitiga penutup atap di kedua sisi.
                const gableShape = new THREE.Shape();
                gableShape.moveTo(-HOUSE_D / 2, 0);
                gableShape.lineTo(HOUSE_D / 2, 0);
                gableShape.lineTo(0, ROOF_RISE);
                gableShape.closePath();
                const gableGeometry = new THREE.ShapeGeometry(gableShape);
                [1, -1].forEach((side) => {
                    const gable = new THREE.Mesh(gableGeometry, wallMaterial);
                    gable.rotation.y = side * Math.PI / 2;
                    gable.position.set(side * HOUSE_W / 2, HOUSE_H, 0);
                    gable.castShadow = true;
                    group.add(gable);
                });

                if (roofPanels) {
                    const frontPanels = Math.min(state.panels, 12);
                    const backPanels = Math.min(Math.max(state.panels - 12, 0), 12);
                    addPanelArray(frontPanels, SLOPE_ANGLE, HOUSE_H + ROOF_RISE / 2, HOUSE_D / 4);
                    addPanelArray(backPanels, -SLOPE_ANGLE, HOUSE_H + ROOF_RISE / 2, -HOUSE_D / 4);
                }
            }

            // Lahan/halaman: panel dipasang di rangka berdiri di samping rumah.
            if (space === 'lahan') {
                const count = Math.min(state.panels, 12);
                const columns = Math.min(6, Math.max(1, count));
                const rows = Math.ceil(count / columns);
                const spreadX = 0.95;
                const spreadZ = 1.42;
                const frameMaterial = new THREE.MeshStandardMaterial({ color: colors.pole, roughness: 0.45, metalness: 0.6 });

                // Rangka berdiri di halaman depan-kiri, tidak menutup fasad.
                const stand = new THREE.Group();
                stand.position.set(-5.6, 0, 4.2);
                stand.rotation.y = 0.2;
                group.add(stand);

                const frameWidth = (columns - 1) * spreadX + 0.96;
                const frameDepth = (rows - 1) * spreadZ + 1.36;
                const tiltAngle = 0.28;
                const tiltCenterY = 1.12;
                const edgeDrop = Math.sin(tiltAngle) * (frameDepth / 2 + 0.62);
                const frontY = tiltCenterY - edgeDrop;
                const backY = tiltCenterY + edgeDrop;

                const tilt = new THREE.Group();
                tilt.rotation.x = tiltAngle;
                tilt.position.y = tiltCenterY;
                stand.add(tilt);

                let placed = 0;
                for (let row = 0; row < rows; row++) {
                    for (let column = 0; column < columns; column++) {
                        if (placed >= count) break;
                        const panel = new THREE.Mesh(panelGeometry, panelMaterial);
                        panel.position.set(
                            -((columns - 1) * spreadX) / 2 + column * spreadX,
                            0.08,
                            rows === 1 ? 0 : (row - 0.5) * spreadZ,
                        );
                        panel.castShadow = true;
                        tilt.add(panel);
                        placed++;
                    }
                }

                [[-1, frontY], [1, backY]].forEach(([side, height]) => {
                    const rail = new THREE.Mesh(new THREE.BoxGeometry(frameWidth, 0.07, 0.07), frameMaterial);
                    rail.position.set(0, height, side * (frameDepth / 2 - 0.12));
                    stand.add(rail);
                });

                [1, -1].forEach((sx) => {
                    [[1, frontY], [-1, backY]].forEach(([sz, height]) => {
                        const leg = new THREE.Mesh(new THREE.CylinderGeometry(0.045, 0.05, height, 10), frameMaterial);
                        leg.position.set(sx * (frameWidth / 2 - 0.12), height / 2, sz * (frameDepth / 2 - 0.12));
                        leg.castShadow = true;
                        stand.add(leg);
                    });
                });
            }

            // ---- Baterai ----
            if (state.batteries > 0) {
                const cabinetX = HOUSE_W / 2 + 0.95;
                const cabinetZ = 0.95;

                const cabinet = new THREE.Mesh(
                    new THREE.BoxGeometry(1.02, 1.58, 0.68),
                    new THREE.MeshStandardMaterial({ color: colors.battery, roughness: 0.55, metalness: 0.18 }),
                );
                cabinet.position.set(cabinetX, 0.79, cabinetZ);
                cabinet.castShadow = true;
                cabinet.receiveShadow = true;
                group.add(cabinet);

                const lid = new THREE.Mesh(
                    new THREE.BoxGeometry(1.1, 0.1, 0.76),
                    new THREE.MeshStandardMaterial({ color: colors.batterySlot, roughness: 0.6, metalness: 0.2 }),
                );
                lid.position.set(cabinetX, 1.62, cabinetZ);
                cabinet.castShadow = true;
                group.add(lid);

                const slots = Math.min(6, state.batteries);
                const slotGeometry = new THREE.BoxGeometry(0.76, 0.12, 0.04);
                const slotMaterial = new THREE.MeshStandardMaterial({
                    color: colors.batterySlot,
                    roughness: 0.4,
                    metalness: 0.1,
                    emissive: colors.batterySlot,
                    emissiveIntensity: 0.25,
                });
                for (let i = 0; i < slots; i++) {
                    const slot = new THREE.Mesh(slotGeometry, slotMaterial);
                    slot.position.set(cabinetX, 0.34 + i * 0.19, cabinetZ + 0.35);
                    group.add(slot);
                }

            }

            // ---- Inverter di dinding depan ----
            const inverterGeometry = new THREE.BoxGeometry(0.46, 0.62, 0.16);
            const inverterMaterial = new THREE.MeshStandardMaterial({
                color: colors.inverter,
                roughness: 0.42,
                metalness: 0.3,
            });
            const addInverter = (x) => {
                const inverter = new THREE.Mesh(inverterGeometry, inverterMaterial);
                inverter.position.set(x, 1.62, front + 0.1);
                inverter.castShadow = true;
                group.add(inverter);

                const display = new THREE.Mesh(
                    new THREE.BoxGeometry(0.18, 0.12, 0.02),
                    new THREE.MeshBasicMaterial({ color: 0xdbeafe }),
                );
                display.position.set(x, 1.72, front + 0.19);
                group.add(display);

                const led = new THREE.Mesh(
                    new THREE.SphereGeometry(0.03, 10, 8),
                    new THREE.MeshBasicMaterial({ color: 0x22c55e }),
                );
                led.position.set(x - 0.14, 1.42, front + 0.19);
                group.add(led);
            };
            [1.42, -0.68].slice(0, Math.min(2, state.inverters)).forEach(addInverter);

            // ---- Tiang PLN + kabel ----
            if (state.grid) {
                const poleX = -(HOUSE_W / 2) - 1.9;
                const poleZ = 1.5;

                const pole = new THREE.Mesh(
                    new THREE.CylinderGeometry(0.09, 0.11, 4.7, 12),
                    new THREE.MeshStandardMaterial({ color: colors.pole, roughness: 0.6, metalness: 0.35 }),
                );
                pole.position.set(poleX, 2.35, poleZ);
                pole.castShadow = true;
                group.add(pole);

                const arm = new THREE.Mesh(
                    new THREE.BoxGeometry(1.15, 0.1, 0.1),
                    new THREE.MeshStandardMaterial({ color: colors.pole, roughness: 0.6, metalness: 0.35 }),
                );
                arm.position.set(poleX, 4.42, poleZ);
                group.add(arm);

                const curve = new THREE.QuadraticBezierCurve3(
                    new THREE.Vector3(poleX + 0.55, 4.4, poleZ),
                    new THREE.Vector3((poleX + 0.55 - HOUSE_W / 2) / 2, 3.35, (poleZ + 1.1) / 2),
                    new THREE.Vector3(-HOUSE_W / 2 - 0.2, HOUSE_H + 0.35, 1.1),
                );
                const cable = new THREE.Mesh(
                    new THREE.TubeGeometry(curve, 24, 0.022, 6, false),
                    new THREE.MeshStandardMaterial({ color: colors.cable, roughness: 0.5, metalness: 0.4 }),
                );
                group.add(cable);
            }

            // ---- Matahari + taman ----
            const leafMaterial = new THREE.MeshStandardMaterial({ color: colors.leaf, roughness: 0.85 });
            const leafDarkMaterial = new THREE.MeshStandardMaterial({ color: colors.leafDark, roughness: 0.85 });
            const bushSpots = space === 'lahan'
                ? [[-1.3, 2.9, 0.5, 0], [2.9, 3.6, 0.45, 1], [-3.4, 2.0, 0.38, 1]]
                : [[-2.6, 3.4, 0.6, 0], [2.9, 3.6, 0.45, 1], [-3.4, 2.2, 0.38, 1]];
            bushSpots.forEach(([x, z, size, dark]) => {
                const bush = new THREE.Mesh(new THREE.IcosahedronGeometry(size, 0), dark ? leafDarkMaterial : leafMaterial);
                bush.position.set(x, size * 0.85, z);
                bush.castShadow = true;
                group.add(bush);
            });

            fit();
            render();
        };

        // Cahaya.
        const hemisphere = new THREE.HemisphereLight(0xffffff, isDark() ? 0x14532d : 0xc7f9d8, 1.15);
        scene.add(hemisphere);

        const key = new THREE.DirectionalLight(0xffffff, 1.5);
        key.position.set(8, 12, 9);
        key.castShadow = true;
        key.shadow.mapSize.set(1024, 1024);
        key.shadow.camera.left = -14;
        key.shadow.camera.right = 14;
        key.shadow.camera.top = 14;
        key.shadow.camera.bottom = -14;
        key.shadow.bias = -0.0006;
        scene.add(key);

        const fill = new THREE.DirectionalLight(0xffffff, 0.35);
        fill.position.set(-8, 6, -6);
        scene.add(fill);

        const resize = () => {
            const width = el.clientWidth || 420;
            const height = el.clientHeight || 300;
            renderer.setSize(width, height, false);
            camera.aspect = width / height;
            camera.updateProjectionMatrix();
            fit();
            render();
        };

        // Geser untuk memutar, scroll atau cubit untuk zoom ringan.
        const pointers = new Map();
        let dragging = false;
        let lastX = 0;
        let lastY = 0;
        let pinchStart = 0;
        let pinchRadius = 0;

        const applyZoom = (next) => {
            radius = Math.min(fitRadius * 1.5, Math.max(fitRadius * 0.6, next));
            placeCamera();
            render();
        };

        renderer.domElement.addEventListener('pointerdown', (event) => {
            pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
            renderer.domElement.setPointerCapture(event.pointerId);

            if (pointers.size === 2) {
                const [a, b] = [...pointers.values()];
                pinchStart = Math.hypot(a.x - b.x, a.y - b.y);
                pinchRadius = radius;
                dragging = false;
                return;
            }

            dragging = true;
            lastX = event.clientX;
            lastY = event.clientY;
            renderer.domElement.style.cursor = 'grabbing';
        });
        renderer.domElement.addEventListener('pointermove', (event) => {
            if (!pointers.has(event.pointerId)) return;
            pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });

            if (pointers.size === 2) {
                const [a, b] = [...pointers.values()];
                const distance = Math.hypot(a.x - b.x, a.y - b.y);
                if (pinchStart > 0 && distance > 0) {
                    applyZoom(pinchRadius * (pinchStart / distance));
                }
                return;
            }

            if (!dragging) return;
            const dx = event.clientX - lastX;
            const dy = event.clientY - lastY;
            lastX = event.clientX;
            lastY = event.clientY;
            theta -= dx * 0.007;
            phi = Math.min(1.4, Math.max(0.45, phi - dy * 0.006));
            placeCamera();
            render();
        });
        const stopDrag = (event) => {
            pointers.delete(event.pointerId);
            if (pointers.size < 2) pinchStart = 0;
            dragging = false;
            renderer.domElement.style.cursor = 'grab';
            if (event && renderer.domElement.hasPointerCapture(event.pointerId)) {
                renderer.domElement.releasePointerCapture(event.pointerId);
            }
        };
        renderer.domElement.addEventListener('pointerup', stopDrag);
        renderer.domElement.addEventListener('pointercancel', stopDrag);

        // Scroll untuk zoom, klik ganda untuk kembali ke tampilan awal.
        renderer.domElement.addEventListener('wheel', (event) => {
            event.preventDefault();
            applyZoom(radius * Math.exp(event.deltaY * 0.0011));
        }, { passive: false });

        renderer.domElement.addEventListener('dblclick', () => {
            theta = 0.62;
            phi = 1.02;
            fit();
            render();
        });

        const api = {
            state,
            update(data) {
                Object.assign(state, data);
                rebuild();
            },
        };

        instances.set(el, api);
        rebuild();
        resize();

        if (typeof ResizeObserver !== 'undefined') {
            new ResizeObserver(() => resize()).observe(el);
        }

        let lastDark = isDark();
        new MutationObserver(() => {
            const nowDark = isDark();
            if (nowDark === lastDark) return;
            lastDark = nowDark;
            rebuild();
        }).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

        return api;
    };

    const boot = () => {
        let mounted = false;

        document.querySelectorAll('[data-plts-house-3d]').forEach((el) => {
            const wrapper = el.closest('.plts-house3d');
            const fallback = wrapper ? wrapper.querySelector('svg') : null;

            const api = createHouse(el);
            if (!api) return;

            mounted = true;
            el.hidden = false;
            el.dataset.ready = '1';
            el.setAttribute('role', 'img');
            if (fallback) fallback.style.display = 'none';
        });

        if (mounted) {
            document.querySelectorAll('[data-plts-3d-hint]').forEach((hint) => {
                hint.hidden = false;
            });
        }

        window.dispatchEvent(new Event('plts3d:ready'));
    };

    window.Plts3D = {
        update(el, data) {
            if (!el) return;
            el.dataset.panels = data.panels;
            el.dataset.batteries = data.batteries;
            el.dataset.inverters = data.inverters;
            el.dataset.grid = data.grid ? '1' : '0';
            el.dataset.space = data.space || 'genteng';

            const instance = instances.get(el);
            if (instance) instance.update(data);
        },
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
</script>
