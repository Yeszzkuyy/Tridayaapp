{{-- Three.js r180 (MIT) untuk pratinjau ruangan 3D. Library di-vendor di
     public/vendor/three supaya tidak bergantung pada CDN saat runtime.
     Halaman tetap punya gambar SVG sebagai cadangan bila WebGL gagal. --}}
<script type="module">
import * as THREE from '/vendor/three/three.module.min.js';

(function () {
    'use strict';

    if (window.__vicon3dBooted) return;
    window.__vicon3dBooted = true;

    const instances = new WeakMap();
    const isDark = () => document.documentElement.classList.contains('dark');

    const palette = (state) => {
        const base = isDark()
            ? { floor: 0x5a4130, rug: 0x3b4a5f, table: 0x8a5a2b, chair: 0x64748b, chairBack: 0x94a3b8, wall: 0x64748b, sideWall: 0x263449, plinth: 0x1e293b, ground: 0x111827, panel: 0x111827, door: 0x78350f, plant: 0x166534, pot: 0x7c2d12, accent: 0x38bdf8, screen: 0x020617, frame: 0x0f172a, metal: 0x94a3b8, line: 0x475569 }
            : { floor: 0xd9c3a3, rug: 0xcfc5b6, table: 0xb08968, chair: 0x64748b, chairBack: 0x94a3b8, wall: 0xcbd5e1, sideWall: 0xe2e8f0, plinth: 0xcbd5e1, ground: 0xf1f5f9, panel: 0x0f172a, door: 0x8b5e3c, plant: 0x22c55e, pot: 0x92400e, accent: 0x0284c7, screen: 0x0f172a, frame: 0x1e293b, metal: 0x64748b, line: 0xcbd5e1 };

        return {
            ...base,
            wall: state.wall || base.wall,
            table: state.table || base.table,
        };
    };

    const number = (value, fallback) => {
        const n = Number(value);
        return Number.isFinite(n) ? n : fallback;
    };

    const readData = (el) => ({
        length: Math.max(2, number(el.dataset.length, 6)),
        width: Math.max(2, number(el.dataset.width, 4)),
        seats: Math.max(1, number(el.dataset.seats, 6)),
        mics: Math.max(0, number(el.dataset.mics, 0)),
        speakers: Math.max(0, number(el.dataset.speakers, 0)),
        dual: el.dataset.dual === '1',
        displayQty: Math.max(1, number(el.dataset.displayQty, el.dataset.dual === '1' ? 2 : 1)),
        displayIn: Math.max(32, number(el.dataset.displayIn, 65)),
        ceiling: Math.max(2.2, number(el.dataset.ceiling, 3)),
        cameras: Math.max(1, number(el.dataset.cameras, 1)),
        wall: el.dataset.wall || null,
        platform: el.dataset.platform || '',
        device: el.dataset.device || '',
        roomType: el.dataset.roomType || 'small',
        micMode: el.dataset.micMode || 'table',
    });

    const disposeGroup = (group) => {
        group.traverse((object) => {
            if (object.geometry) object.geometry.dispose();
            if (object.material) {
                (Array.isArray(object.material) ? object.material : [object.material]).forEach((material) => {
                    if (material.map) material.map.dispose();
                    material.dispose();
                });
            }
        });
        while (group.children.length) group.remove(group.children[0]);
    };

    const createRoom = (el) => {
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
        renderer.toneMappingExposure = 1.05;

        el.innerHTML = '';
        el.appendChild(renderer.domElement);
        renderer.domElement.style.display = 'block';
        renderer.domElement.style.width = '100%';
        renderer.domElement.style.height = '100%';
        renderer.domElement.style.cursor = 'grab';
        renderer.domElement.style.touchAction = 'none';

        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(38, 1, 0.1, 200);
        const group = new THREE.Group();
        scene.add(group);

        let hemisphereLight = null;
        let keyLight = null;
        let fillLight = null;

        // Kamera pratinjau disetel setinggi mata orang berdiri (1,55 m) supaya
        // ruangan terlihat seperti saat teknisi berdiri di depannya.
        const EYE_HEIGHT = 1.55;
        const target = new THREE.Vector3(0, 1.35, 0);
        let theta = 0.5;
        let phi = 1.54;
        let radius = 12;

        const eyePhi = () => Math.acos(Math.min(0.6, Math.max(-0.15, (EYE_HEIGHT - target.y) / radius)));

        const resize = () => {
            const width = el.clientWidth || 420;
            const height = el.clientHeight || 300;
            renderer.setSize(width, height, false);
            camera.aspect = width / height;
            camera.updateProjectionMatrix();
            placeCamera();
            renderer.render(scene, camera);
        };

        const placeCamera = () => {
            const sinPhi = Math.sin(phi);
            camera.position.set(
                target.x + radius * sinPhi * Math.sin(theta),
                target.y + radius * Math.cos(phi),
                target.z + radius * sinPhi * Math.cos(theta),
            );
            camera.lookAt(target);
        };

        let fitRadius = 8;
        const fit = (resetView) => {
            const maxDim = Math.max(state.length, state.width);
            const distance = (maxDim / 2) / Math.tan(THREE.MathUtils.degToRad(camera.fov / 2)) * 0.76;
            radius = Math.max(6.5, distance);
            fitRadius = radius;
            if (resetView) {
                theta = 0.55;
                phi = eyePhi();
            }
            placeCamera();
        };

        const screenMaterial = () => new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.35, metalness: 0.1, emissive: 0x0b1220, emissiveIntensity: 0.6 });

        const rebuild = (resetView) => {
            const colors = palette(state);
            disposeGroup(group);

            if (hemisphereLight) hemisphereLight.intensity = isDark() ? 1.9 : 1.25;
            if (keyLight) keyLight.intensity = isDark() ? 2.0 : 1.55;
            if (fillLight) fillLight.intensity = isDark() ? 0.7 : 0.42;

            const length = state.length;
            const width = state.width;
            const wallHeight = Math.min(Math.max(state.ceiling, 2.4), 3.6);

            // Lantai kayu dengan alas (plinth) dan tanah di sekelilingnya,
            // supaya ruangan tidak terlihat seperti kotak yang melayang.
            const floorCanvas = document.createElement('canvas');
            floorCanvas.width = 512;
            floorCanvas.height = 512;
            const floorCtx = floorCanvas.getContext('2d');
            floorCtx.fillStyle = isDark() ? '#5a4130' : '#d9c3a3';
            floorCtx.fillRect(0, 0, 512, 512);
            const plankH = 64;
            for (let row = 0; row < 8; row++) {
                floorCtx.fillStyle = row % 2 === 0
                    ? (isDark() ? '#6a4d38' : '#e0cbaa')
                    : (isDark() ? '#503a2b' : '#d3bb97');
                floorCtx.fillRect(0, row * plankH, 512, plankH - 2);
                floorCtx.fillStyle = 'rgba(15, 23, 42, .18)';
                floorCtx.fillRect(0, row * plankH + plankH - 2, 512, 2);
                const offset = row % 2 === 0 ? 0 : 128;
                for (let x = offset; x < 512; x += 256) {
                    floorCtx.fillStyle = 'rgba(15, 23, 42, .12)';
                    floorCtx.fillRect(x, row * plankH, 2, plankH - 2);
                }
            }
            const floorTexture = new THREE.CanvasTexture(floorCanvas);
            floorTexture.wrapS = THREE.RepeatWrapping;
            floorTexture.wrapT = THREE.RepeatWrapping;
            floorTexture.repeat.set(Math.max(1, width / 2.4), Math.max(1, length / 2.4));
            floorTexture.colorSpace = THREE.SRGBColorSpace;

            const ground = new THREE.Mesh(
                new THREE.PlaneGeometry(width + 9, length + 9),
                new THREE.MeshStandardMaterial({ color: colors.ground, roughness: 1, metalness: 0 }),
            );
            ground.rotation.x = -Math.PI / 2;
            ground.position.y = -0.2;
            ground.receiveShadow = true;
            group.add(ground);

            const plinth = new THREE.Mesh(
                new THREE.BoxGeometry(width + 0.8, 0.16, length + 0.8),
                new THREE.MeshStandardMaterial({ color: colors.plinth, roughness: 0.9, metalness: 0 }),
            );
            plinth.position.y = -0.08;
            plinth.receiveShadow = true;
            group.add(plinth);

            const floor = new THREE.Mesh(
                new THREE.PlaneGeometry(width, length),
                new THREE.MeshStandardMaterial({ map: floorTexture, roughness: 0.82, metalness: 0.02 }),
            );
            floor.rotation.x = -Math.PI / 2;
            floor.position.y = 0.002;
            floor.receiveShadow = true;
            group.add(floor);

            // ---- Dinding potongan dengan warna sesuai jenis ruangan ----
            const wallMaterial = new THREE.MeshStandardMaterial({ color: colors.wall, roughness: 0.9, metalness: 0, side: THREE.FrontSide });
            const backWall = new THREE.Mesh(new THREE.PlaneGeometry(width, wallHeight), wallMaterial);
            backWall.position.set(0, wallHeight / 2, -length / 2 + 0.002);
            group.add(backWall);

            const sideWallMaterial = new THREE.MeshStandardMaterial({ color: colors.sideWall, roughness: 0.95, metalness: 0, side: THREE.FrontSide });
            const sideWall = new THREE.Mesh(new THREE.PlaneGeometry(length, wallHeight), sideWallMaterial);
            sideWall.rotation.y = Math.PI / 2;
            sideWall.position.set(-width / 2 + 0.002, wallHeight / 2, 0);
            group.add(sideWall);

            const trimMaterial = new THREE.MeshStandardMaterial({ color: isDark() ? 0x0f172a : 0xf1f5f9, roughness: 0.6 });
            const backTrim = new THREE.Mesh(new THREE.BoxGeometry(width, 0.1, 0.035), trimMaterial);
            backTrim.position.set(0, 0.05, -length / 2 + 0.018);
            group.add(backTrim);
            const sideTrim = new THREE.Mesh(new THREE.BoxGeometry(0.035, 0.1, length), trimMaterial);
            sideTrim.position.set(-width / 2 + 0.018, 0.05, 0);
            group.add(sideTrim);

            const backTopTrim = new THREE.Mesh(new THREE.BoxGeometry(width, 0.06, 0.03), trimMaterial);
            backTopTrim.position.set(0, wallHeight - 0.03, -length / 2 + 0.018);
            group.add(backTopTrim);
            const sideTopTrim = new THREE.Mesh(new THREE.BoxGeometry(0.03, 0.06, length), trimMaterial);
            sideTopTrim.position.set(-width / 2 + 0.018, wallHeight - 0.03, 0);
            group.add(sideTopTrim);

            // ---- Pintu di dinding samping, memberi skala ruangan ----
            const doorZ = Math.min(length * 0.12, length / 2 - 0.9);
            const doorWidth = 0.92;
            const doorHeight = 2.08;
            const doorMaterial = new THREE.MeshStandardMaterial({ color: colors.door, roughness: 0.7, metalness: 0.05 });
            const doorFrame = new THREE.Mesh(new THREE.BoxGeometry(0.05, doorHeight + 0.12, doorWidth + 0.14), trimMaterial);
            doorFrame.position.set(-width / 2 + 0.026, (doorHeight + 0.12) / 2, doorZ);
            group.add(doorFrame);
            const doorPanel = new THREE.Mesh(new THREE.BoxGeometry(0.035, doorHeight, doorWidth), doorMaterial);
            doorPanel.position.set(-width / 2 + 0.055, doorHeight / 2, doorZ);
            group.add(doorPanel);
            const handle = new THREE.Mesh(
                new THREE.SphereGeometry(0.04, 12, 10),
                new THREE.MeshStandardMaterial({ color: 0xd4af37, roughness: 0.35, metalness: 0.7 }),
            );
            handle.position.set(-width / 2 + 0.1, 1.03, doorZ + doorWidth / 2 - 0.12);
            group.add(handle);

            // ---- Ukuran meja dan karpet ----
            const visibleSeats = Math.min(20, state.seats);
            const tableDepth = Math.min(Math.max(state.seats * 0.38, 1.4), Math.min(length * 0.6, 5.0));
            const tableWidth = Math.min(Math.max(width * 0.42, 1.05), 1.55);

            const rug = new THREE.Mesh(
                new THREE.BoxGeometry(Math.min(width - 0.3, tableWidth + 2.6), 0.012, Math.min(length - 0.3, tableDepth + 1.6)),
                new THREE.MeshStandardMaterial({ color: colors.rug, roughness: 1, metalness: 0 }),
            );
            rug.position.set(0, 0.006, 0);
            rug.receiveShadow = true;
            group.add(rug);

            // ---- Layar di dinding belakang ----
            const physicalWidth = state.displayIn * 0.0254 * 16 / Math.hypot(16, 9);
            const physicalHeight = physicalWidth * 9 / 16;
            const gap = 0.08;
            const totalWidth = physicalWidth * state.displayQty + gap * (state.displayQty - 1);
            const maxWidth = Math.max(0.6, width - 0.5);
            const displayScale = totalWidth > maxWidth ? maxWidth / totalWidth : 1;
            const screenWidth = physicalWidth * displayScale;
            const screenHeight = physicalHeight * displayScale;
            const screenY = Math.min(1.85, wallHeight - screenHeight / 2 - 0.2);
            let screenX = -(screenWidth * state.displayQty + gap * (state.displayQty - 1)) / 2;

            // Panel dinding gelap di belakang layar supaya TV terlihat menyatu
            // dan warna ruangan tidak mendominasi seluruh pandangan.
            const mediaPanel = new THREE.Mesh(
                new THREE.BoxGeometry(Math.min(width - 0.4, screenWidth * state.displayQty + gap * (state.displayQty - 1) + 0.8), Math.min(wallHeight - 0.35, screenHeight + 0.8), 0.05),
                new THREE.MeshStandardMaterial({ color: colors.panel, roughness: 0.72, metalness: 0.08 }),
            );
            mediaPanel.position.set(0, screenY, -length / 2 + 0.028);
            group.add(mediaPanel);

            const createScreenTexture = () => {
                const canvas = document.createElement('canvas');
                canvas.width = 512;
                canvas.height = 288;
                const ctx = canvas.getContext('2d');
                const gradient = ctx.createLinearGradient(0, 0, 512, 288);
                gradient.addColorStop(0, '#0b1220');
                gradient.addColorStop(1, '#0c4a6e');
                ctx.fillStyle = gradient;
                ctx.fillRect(0, 0, 512, 288);

                const tiles = [[24, 24], [184, 24], [344, 24], [24, 132], [184, 132], [344, 132]];
                const tileColors = ['#155e75', '#1e3a8a', '#166534', '#334155', '#0f766e', '#7c2d12'];
                tiles.forEach(([x, y], index) => {
                    ctx.fillStyle = tileColors[index];
                    ctx.fillRect(x, y, 144, 90);
                    ctx.fillStyle = '#475569';
                    ctx.fillRect(x + 54, y + 18, 36, 36);
                    ctx.fillRect(x + 38, y + 60, 68, 18);
                });
                ctx.fillStyle = 'rgba(15, 23, 42, .9)';
                ctx.fillRect(24, 242, 464, 24);
                ctx.fillStyle = '#22d3ee';
                ctx.fillRect(244, 249, 24, 10);

                return new THREE.CanvasTexture(canvas);
            };

            for (let i = 0; i < state.displayQty; i++) {
                const frame = new THREE.Mesh(
                    new THREE.BoxGeometry(screenWidth + 0.07, screenHeight + 0.07, 0.05),
                    new THREE.MeshStandardMaterial({ color: colors.frame, roughness: 0.45, metalness: 0.4 }),
                );
                frame.position.set(screenX + screenWidth / 2, screenY, -length / 2 + 0.06);
                frame.castShadow = true;
                group.add(frame);

                const screen = new THREE.Mesh(
                    new THREE.PlaneGeometry(screenWidth, screenHeight),
                    new THREE.MeshBasicMaterial({ map: createScreenTexture() }),
                );
                screen.position.set(screenX + screenWidth / 2, screenY, -length / 2 + 0.09);
                group.add(screen);

                screenX += screenWidth + gap;
            }

            // ---- Kamera bar di atas layar (plus kamera belakang bila perlu) ----
            const buildCameraBar = (scale = 1) => {
                const bar = new THREE.Group();
                const body = new THREE.Mesh(
                    new THREE.BoxGeometry(0.68 * scale, 0.11 * scale, 0.12 * scale),
                    new THREE.MeshStandardMaterial({ color: colors.frame, roughness: 0.35, metalness: 0.5 }),
                );
                body.castShadow = true;
                bar.add(body);

                const lens = new THREE.Mesh(
                    new THREE.CylinderGeometry(0.045 * scale, 0.045 * scale, 0.035 * scale, 24),
                    new THREE.MeshStandardMaterial({
                        color: 0x0ea5e9,
                        roughness: 0.18,
                        metalness: 0.25,
                        emissive: 0x0369a1,
                        emissiveIntensity: 0.45,
                    }),
                );
                lens.rotation.x = Math.PI / 2;
                lens.position.set(0, 0, 0.105 * scale);
                bar.add(lens);

                const ring = new THREE.Mesh(
                    new THREE.TorusGeometry(0.052 * scale, 0.009 * scale, 8, 24),
                    new THREE.MeshBasicMaterial({ color: 0x7dd3fc }),
                );
                ring.position.set(0, 0, 0.102 * scale);
                bar.add(ring);

                const led = new THREE.Mesh(
                    new THREE.SphereGeometry(0.013 * scale, 10, 10),
                    new THREE.MeshBasicMaterial({ color: 0x22c55e }),
                );
                led.position.set(0.25 * scale, 0.025 * scale, 0.085 * scale);
                bar.add(led);

                const bracket = new THREE.Mesh(
                    new THREE.BoxGeometry(0.08, 0.12, 0.05),
                    new THREE.MeshStandardMaterial({ color: colors.frame, roughness: 0.5, metalness: 0.4 }),
                );
                bracket.position.set(0, 0.075, -0.075);
                bar.add(bracket);

                return bar;
            };

            // Kamera PTZ: badan dinding dengan kepala putar dan lensa bulat,
            // dipakai saat perangkat dipilih terpisah (PTZ + mic & speaker).
            const buildPtzCamera = (scale = 1) => {
                const cam = new THREE.Group();

                const body = new THREE.Mesh(
                    new THREE.BoxGeometry(0.24 * scale, 0.15 * scale, 0.22 * scale),
                    new THREE.MeshStandardMaterial({ color: colors.frame, roughness: 0.4, metalness: 0.5 }),
                );
                body.castShadow = true;
                cam.add(body);

                const head = new THREE.Mesh(
                    new THREE.CylinderGeometry(0.095 * scale, 0.11 * scale, 0.1 * scale, 28),
                    new THREE.MeshStandardMaterial({ color: colors.frame, roughness: 0.35, metalness: 0.55 }),
                );
                head.rotation.x = Math.PI / 2;
                head.position.set(0, -0.055 * scale, 0.07 * scale);
                head.castShadow = true;
                cam.add(head);

                const lens = new THREE.Mesh(
                    new THREE.CylinderGeometry(0.05 * scale, 0.05 * scale, 0.022 * scale, 24),
                    new THREE.MeshStandardMaterial({
                        color: 0x0f172a,
                        roughness: 0.15,
                        metalness: 0.4,
                        emissive: 0x0369a1,
                        emissiveIntensity: 0.4,
                    }),
                );
                lens.rotation.x = Math.PI / 2;
                lens.position.set(0, -0.055 * scale, 0.125 * scale);
                cam.add(lens);

                const bracket = new THREE.Mesh(
                    new THREE.BoxGeometry(0.14 * scale, 0.1 * scale, 0.05 * scale),
                    new THREE.MeshStandardMaterial({ color: colors.frame, roughness: 0.5, metalness: 0.4 }),
                );
                bracket.position.set(0, 0.11 * scale, -0.09 * scale);
                cam.add(bracket);

                return cam;
            };

            const deviceKind = state.device === 'bar' || state.device === 'separate'
                ? state.device
                : (state.mics > 0 ? 'separate' : 'bar');
            const buildFrontCamera = deviceKind === 'bar' ? buildCameraBar : buildPtzCamera;

            const frontCamera = buildFrontCamera(1);
            if (deviceKind === 'bar') {
                frontCamera.position.set(0, Math.max(0.55, screenY - screenHeight / 2 - 0.19), -length / 2 + 0.16);
            } else if (state.roomType === 'medium') {
                frontCamera.position.set(0, 1.35, -length / 2 + 0.16);
            } else {
                // PTZ selalu di bawah layar pada ketinggian mata peserta.
                const screenBottom = screenY - screenHeight / 2;
                const cameraY = Math.max(1.15, Math.min(1.4, screenBottom - 0.14));
                frontCamera.position.set(0, cameraY, -length / 2 + 0.16);
            }
            group.add(frontCamera);

            if (state.cameras > 1) {
                const rearCamera = (deviceKind === 'bar' ? buildCameraBar : buildPtzCamera)(0.9);
                // Kamera kedua ditempel ke dinding samping yang terlihat, bukan
                // melayang di sisi ruangan yang dipotong.
                rearCamera.position.set(-width / 2 + 0.1, 1.5, length * 0.2);
                rearCamera.rotation.y = Math.PI / 2;
                group.add(rearCamera);
            }

            // ---- Speaker dinding ----
            // Semua speaker ditempel ke dinding yang digambar supaya tidak ada
            // perangkat yang tampak melayang di ruangan potongan.
            if (state.speakers > 0) {
                const speakerBodyMaterial = new THREE.MeshStandardMaterial({ color: 0xe2e8f0, roughness: 0.6, metalness: 0.15 });
                const speakerGrilleMaterial = new THREE.MeshStandardMaterial({ color: 0x475569, roughness: 0.85 });

                const wallSpeaker = (x, y, z, rotationY = 0) => {
                    const speakerGroup = new THREE.Group();
                    const body = new THREE.Mesh(new THREE.BoxGeometry(0.18, 0.3, 0.12), speakerBodyMaterial);
                    body.castShadow = true;
                    speakerGroup.add(body);

                    [0.06, -0.06].forEach((offset) => {
                        const grille = new THREE.Mesh(new THREE.CircleGeometry(0.045, 18), speakerGrilleMaterial);
                        grille.position.set(0, offset, 0.065);
                        speakerGroup.add(grille);
                    });

                    speakerGroup.position.set(x, y, z);
                    speakerGroup.rotation.y = rotationY;
                    group.add(speakerGroup);
                };

                const speakerX = Math.min(width * 0.38, screenWidth / 2 + 0.4);
                wallSpeaker(-speakerX, 1.9, -length / 2 + 0.1);
                if (state.speakers > 1) wallSpeaker(speakerX, 1.9, -length / 2 + 0.1);

                if (state.speakers > 2) {
                    wallSpeaker(-width / 2 + 0.12, 2.0, -length * 0.18, Math.PI / 2);
                    if (state.speakers > 3) wallSpeaker(-width / 2 + 0.12, 2.0, length * 0.18, Math.PI / 2);
                }
            }

            // ---- Meja dengan sudut membulat ----
            const tableTop = 0.74;
            const roundedTableShape = (w, d, r) => {
                const shape = new THREE.Shape();
                const x = -w / 2;
                const y = -d / 2;
                shape.moveTo(x + r, y);
                shape.lineTo(x + w - r, y);
                shape.quadraticCurveTo(x + w, y, x + w, y + r);
                shape.lineTo(x + w, y + d - r);
                shape.quadraticCurveTo(x + w, y + d, x + w - r, y + d);
                shape.lineTo(x + r, y + d);
                shape.quadraticCurveTo(x, y + d, x, y + d - r);
                shape.lineTo(x, y + r);
                shape.quadraticCurveTo(x, y, x + r, y);

                return shape;
            };

            const tableGeometry = new THREE.ExtrudeGeometry(roundedTableShape(tableWidth, tableDepth, 0.09), {
                depth: 0.06,
                bevelEnabled: true,
                bevelSize: 0.008,
                bevelThickness: 0.008,
                bevelSegments: 2,
                curveSegments: 12,
            });
            tableGeometry.rotateX(-Math.PI / 2);

            const tableTopMesh = new THREE.Mesh(
                tableGeometry,
                new THREE.MeshStandardMaterial({ color: colors.table, roughness: 0.45, metalness: 0.08 }),
            );
            tableTopMesh.position.set(0, tableTop - 0.06, 0);
            tableTopMesh.castShadow = true;
            tableTopMesh.receiveShadow = true;
            group.add(tableTopMesh);

            const apron = new THREE.Mesh(
                new THREE.BoxGeometry(tableWidth - 0.12, 0.045, tableDepth - 0.12),
                new THREE.MeshStandardMaterial({ color: isDark() ? 0x451a03 : 0x78350f, roughness: 0.6 }),
            );
            apron.position.set(0, tableTop - 0.1, 0);
            group.add(apron);

            const legMaterial = new THREE.MeshStandardMaterial({ color: colors.metal, roughness: 0.45, metalness: 0.6 });
            const legGeometry = new THREE.CylinderGeometry(0.025, 0.025, tableTop - 0.08, 12);
            [[-1, -1], [-1, 1], [1, -1], [1, 1]].forEach(([sx, sz]) => {
                const leg = new THREE.Mesh(legGeometry, legMaterial);
                leg.position.set(sx * (tableWidth / 2 - 0.12), (tableTop - 0.08) / 2, sz * (tableDepth / 2 - 0.3));
                leg.castShadow = true;
                group.add(leg);
            });

            // ---- Kursi dengan sandaran, dudukan, dan kaki ----
            const perSide = Math.ceil(visibleSeats / 2);
            const chairFabric = new THREE.MeshStandardMaterial({ color: colors.chair, roughness: 0.8, metalness: 0.03 });
            const chairBackMaterial = new THREE.MeshStandardMaterial({ color: colors.chairBack, roughness: 0.82, metalness: 0.02 });
            const chairLegMaterial = new THREE.MeshStandardMaterial({ color: colors.frame, roughness: 0.5, metalness: 0.45 });
            const seatSpacing = tableDepth / (perSide + 1);
            const chairWidth = Math.min(0.42, seatSpacing * 0.68); // keep a visible gap between chairs
            const chairDepth = 0.42; // from the table edge outward
            const seatGeometry = new THREE.BoxGeometry(chairDepth, 0.07, chairWidth);
            const backGeometry = new THREE.BoxGeometry(0.07, 0.42, chairWidth);
            const chairLegGeometry = new THREE.CylinderGeometry(0.018, 0.018, 0.43, 10);

            for (let i = 0; i < visibleSeats; i++) {
                const side = i < perSide ? -1 : 1;
                const indexInSide = i < perSide ? i : i - perSide;
                const countInSide = side === -1 ? perSide : visibleSeats - perSide;
                const z = -tableDepth / 2 + ((indexInSide + 1) * tableDepth) / (countInSide + 1);
                const chairX = side * (tableWidth / 2 + chairDepth / 2 + 0.08);

                // Dudukan menghadap meja; sandaran berada di sisi luar kursi.
                const seat = new THREE.Mesh(seatGeometry, chairFabric);
                seat.position.set(chairX, 0.47, z);
                seat.castShadow = true;
                seat.receiveShadow = true;
                group.add(seat);

                const back = new THREE.Mesh(backGeometry, chairBackMaterial);
                back.position.set(chairX + side * (chairDepth / 2 - 0.025), 0.72, z);
                back.castShadow = true;
                group.add(back);

                [[-1, -1], [-1, 1], [1, -1], [1, 1]].forEach(([sx, sz]) => {
                    const leg = new THREE.Mesh(chairLegGeometry, chairLegMaterial);
                    leg.position.set(
                        chairX + sx * (chairDepth / 2 - 0.07),
                        0.215,
                        z + sz * (chairWidth / 2 - 0.07),
                    );
                    group.add(leg);
                });
            }

            // Mikrofon tidak digambar sebagai properti 3D: mikrofon meja terlihat
            // seperti objek asing di atas meja dan array plafon akan melayang
            // karena ruangan ditampilkan sebagai potongan tanpa plafon. Jumlah
            // dan jenisnya tetap tampil di daftar perangkat dan catatan audio.

            // ---- Laptop tamu (BYOD): laptop terbuka di meja + kabel ke layar ----
            if (state.platform === 'byod') {
                const laptopX = Math.min(tableWidth * 0.3, 0.4);
                const laptopZ = tableDepth / 2 - 0.32;
                const laptopBody = new THREE.MeshStandardMaterial({
                    color: isDark() ? 0x475569 : 0x94a3b8,
                    roughness: 0.4,
                    metalness: 0.55,
                });
                const laptopDeck = new THREE.MeshStandardMaterial({
                    color: isDark() ? 0x1e293b : 0x64748b,
                    roughness: 0.6,
                    metalness: 0.3,
                });
                const laptopScreen = new THREE.MeshStandardMaterial({
                    color: 0x0f172a,
                    emissive: colors.accent,
                    emissiveIntensity: 0.5,
                    roughness: 0.35,
                    metalness: 0.1,
                });

                const base = new THREE.Mesh(new THREE.BoxGeometry(0.36, 0.016, 0.25), laptopBody);
                base.position.set(laptopX, tableTop + 0.018, laptopZ);
                base.castShadow = true;
                group.add(base);

                const deck = new THREE.Mesh(new THREE.BoxGeometry(0.3, 0.004, 0.16), laptopDeck);
                deck.position.set(laptopX, tableTop + 0.028, laptopZ + 0.02);
                group.add(deck);

                const keyboard = new THREE.Mesh(
                    new THREE.BoxGeometry(0.26, 0.004, 0.1),
                    new THREE.MeshStandardMaterial({ color: isDark() ? 0x0f172a : 0x334155, roughness: 0.75 }),
                );
                keyboard.position.set(laptopX, tableTop + 0.031, laptopZ + 0.035);
                group.add(keyboard);

                const trackpad = new THREE.Mesh(
                    new THREE.BoxGeometry(0.09, 0.004, 0.05),
                    new THREE.MeshStandardMaterial({ color: isDark() ? 0x1e293b : 0x475569, roughness: 0.65 }),
                );
                trackpad.position.set(laptopX, tableTop + 0.031, laptopZ + 0.095);
                group.add(trackpad);

                const lid = new THREE.Group();
                lid.position.set(laptopX, tableTop + 0.026, laptopZ - 0.125);
                lid.rotation.x = -0.24;

                const lidShell = new THREE.Mesh(new THREE.BoxGeometry(0.36, 0.23, 0.012), laptopBody);
                lidShell.position.set(0, 0.115, 0);
                lidShell.castShadow = true;
                lid.add(lidShell);

                const screen = new THREE.Mesh(new THREE.PlaneGeometry(0.325, 0.195), laptopScreen);
                screen.position.set(0, 0.115, 0.0075);
                lid.add(screen);

                group.add(lid);
            }

            // ---- Sideboard di dinding samping untuk ruangan besar ----
            if (width >= 6) {
                const credenzaLength = Math.min(2.4, length * 0.28);
                const credenzaZ = -length * 0.24;
                const bodyMaterial = new THREE.MeshStandardMaterial({ color: colors.door, roughness: 0.65, metalness: 0.05 });
                const topMaterial = new THREE.MeshStandardMaterial({ color: colors.table, roughness: 0.55, metalness: 0.08 });
                const body = new THREE.Mesh(new THREE.BoxGeometry(0.42, 0.72, credenzaLength), bodyMaterial);
                body.position.set(-width / 2 + 0.23, 0.36, credenzaZ);
                body.castShadow = true;
                body.receiveShadow = true;
                group.add(body);
                const top = new THREE.Mesh(new THREE.BoxGeometry(0.48, 0.04, credenzaLength + 0.08), topMaterial);
                top.position.set(-width / 2 + 0.23, 0.74, credenzaZ);
                top.castShadow = true;
                group.add(top);

                const vase = new THREE.Mesh(
                    new THREE.CylinderGeometry(0.075, 0.1, 0.22, 16),
                    new THREE.MeshStandardMaterial({ color: colors.pot, roughness: 0.6, metalness: 0.1 }),
                );
                vase.position.set(-width / 2 + 0.23, 0.87, credenzaZ + credenzaLength * 0.28);
                vase.castShadow = true;
                group.add(vase);
            }

            // ---- Tanaman di sudut, pengisi ruang dan penanda skala ----
            if (width >= 3.4 && length >= 3.4) {
                const plantX = width / 2 - 0.55;
                const plantZ = -length / 2 + 0.7;
                const potMaterial = new THREE.MeshStandardMaterial({ color: colors.pot, roughness: 0.8, metalness: 0.05 });
                const pot = new THREE.Mesh(new THREE.CylinderGeometry(0.19, 0.15, 0.3, 18), potMaterial);
                pot.position.set(plantX, 0.15, plantZ);
                pot.castShadow = true;
                group.add(pot);

                const trunk = new THREE.Mesh(
                    new THREE.CylinderGeometry(0.02, 0.027, 0.5, 10),
                    new THREE.MeshStandardMaterial({ color: 0x78350f, roughness: 0.9 }),
                );
                trunk.position.set(plantX, 0.52, plantZ);
                group.add(trunk);

                const leafMaterial = new THREE.MeshStandardMaterial({ color: colors.plant, roughness: 0.85 });
                [
                    [0, 0.84, 0, 0.19],
                    [0.14, 0.78, 0.05, 0.15],
                    [-0.13, 0.8, -0.04, 0.15],
                    [0.04, 0.93, -0.1, 0.13],
                    [-0.05, 0.9, 0.12, 0.14],
                ].forEach(([dx, y, dz, size]) => {
                    const leaf = new THREE.Mesh(new THREE.IcosahedronGeometry(size, 0), leafMaterial);
                    leaf.position.set(plantX + dx, y, plantZ + dz);
                    leaf.castShadow = true;
                    group.add(leaf);
                });
            }

            fit(resetView);
            renderer.render(scene, camera);
        };

        // Cahaya.
        hemisphereLight = new THREE.HemisphereLight(0xffffff, isDark() ? 0x334155 : 0xcbd5e1, 1.1);
        scene.add(hemisphereLight);
        keyLight = new THREE.DirectionalLight(0xffffff, 1.4);
        keyLight.position.set(4, 9, 7);
        keyLight.castShadow = true;
        keyLight.shadow.mapSize.set(1024, 1024);
        keyLight.shadow.camera.left = -12;
        keyLight.shadow.camera.right = 12;
        keyLight.shadow.camera.top = 12;
        keyLight.shadow.camera.bottom = -12;
        keyLight.shadow.bias = -0.0005;
        scene.add(keyLight);
        fillLight = new THREE.DirectionalLight(0xffffff, 0.35);
        fillLight.position.set(-6, 5, -4);
        scene.add(fillLight);

        // Orbit sederhana: geser untuk memutar, scroll atau cubit untuk zoom.
        const pointers = new Map();
        let dragging = false;
        let lastX = 0;
        let lastY = 0;
        let pinchStart = 0;
        let pinchRadius = 0;

        const applyZoom = (next) => {
            radius = Math.min(fitRadius * 1.6, Math.max(fitRadius * 0.55, next));
            // Zoom tetap mempertahankan tinggi kamera setinggi mata.
            phi = eyePhi();
            placeCamera();
            renderer.render(scene, camera);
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
            phi = Math.min(1.56, Math.max(0.55, phi - dy * 0.006));
            placeCamera();
            renderer.render(scene, camera);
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
            fit(true);
            renderer.render(scene, camera);
        });

        const api = {
            state,
            rebuild,
            update(data) {
                const dimensionChanged = data.length !== state.length || data.width !== state.width;
                Object.assign(state, data);
                rebuild(dimensionChanged);
            },
        };

        instances.set(el, api);
        rebuild(true);
        resize();

        if (typeof ResizeObserver !== 'undefined') {
            new ResizeObserver(() => resize()).observe(el);
        }

        let lastDark = isDark();
        new MutationObserver(() => {
            const nowDark = isDark();
            if (nowDark === lastDark) return;
            lastDark = nowDark;
            rebuild(false);
        }).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

        return api;
    };


    // Render thumbnail 3D untuk kartu pilihan ruangan (satu renderer dipakai
    // bergantian supaya tidak membuka banyak konteks WebGL).
    const renderCardThumbnails = () => {
        const cards = [...document.querySelectorAll('[data-vicon-card]')];
        if (!cards.length) return;

        let renderer;
        try {
            renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, preserveDrawingBuffer: true });
        } catch (error) {
            document.querySelectorAll('.vicon-thumb').forEach((svg) => svg.classList.remove('hidden'));
            return;
        }

        renderer.setPixelRatio(1.5);
        renderer.setSize(320, 240, false);
        renderer.outputColorSpace = THREE.SRGBColorSpace;
        renderer.shadowMap.enabled = true;
        renderer.shadowMap.type = THREE.PCFSoftShadowMap;

        const screenTexture = () => {
            const canvas = document.createElement('canvas');
            canvas.width = 256;
            canvas.height = 144;
            const ctx = canvas.getContext('2d');
            const gradient = ctx.createLinearGradient(0, 0, 256, 144);
            gradient.addColorStop(0, '#0b1220');
            gradient.addColorStop(1, '#0c4a6e');
            ctx.fillStyle = gradient;
            ctx.fillRect(0, 0, 256, 144);
            ['#155e75', '#1e3a8a', '#166534', '#334155'].forEach((color, index) => {
                ctx.fillStyle = color;
                ctx.fillRect(18 + (index % 2) * 116, 18 + Math.floor(index / 2) * 56, 104, 44);
            });
            ctx.fillStyle = 'rgba(15,23,42,.9)';
            ctx.fillRect(18, 116, 220, 14);
            return new THREE.CanvasTexture(canvas);
        };

        const buildThumb = (state) => {
            const colors = palette(state);
            const length = Math.max(2, state.length);
            const width = Math.max(2, state.width);
            const wallHeight = 3;
            const scene = new THREE.Scene();

            const plinth = new THREE.Mesh(
                new THREE.BoxGeometry(width + 0.6, 0.12, length + 0.6),
                new THREE.MeshStandardMaterial({ color: colors.plinth, roughness: 0.9 }),
            );
            plinth.position.y = -0.06;
            scene.add(plinth);

            const floor = new THREE.Mesh(
                new THREE.PlaneGeometry(width, length),
                new THREE.MeshStandardMaterial({ color: isDark() ? 0x5a4130 : 0xd9c3a3, roughness: 0.85 }),
            );
            floor.rotation.x = -Math.PI / 2;
            floor.position.y = 0.002;
            scene.add(floor);

            const rug = new THREE.Mesh(
                new THREE.BoxGeometry(Math.min(width - 0.3, Math.max(1.6, width * 0.7)), 0.01, Math.min(length - 0.3, Math.max(1.6, length * 0.7))),
                new THREE.MeshStandardMaterial({ color: isDark() ? 0x334155 : 0xe7e5e4, roughness: 1 }),
            );
            rug.position.y = 0.005;
            scene.add(rug);

            const wallMaterial = new THREE.MeshStandardMaterial({ color: colors.wall, roughness: 0.9 });
            const backWall = new THREE.Mesh(new THREE.PlaneGeometry(width, wallHeight), wallMaterial);
            backWall.position.set(0, wallHeight / 2, -length / 2 + 0.002);
            scene.add(backWall);
            const sideWall = new THREE.Mesh(
                new THREE.PlaneGeometry(length, wallHeight),
                new THREE.MeshStandardMaterial({ color: colors.sideWall, roughness: 0.95 }),
            );
            sideWall.rotation.y = Math.PI / 2;
            sideWall.position.set(-width / 2 + 0.002, wallHeight / 2, 0);
            scene.add(sideWall);

            const screenWidth = 1.4;
            const screenHeight = 0.79;
            const screenY = 1.62;
            const frame = new THREE.Mesh(
                new THREE.BoxGeometry(screenWidth + 0.08, screenHeight + 0.08, 0.05),
                new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.45, metalness: 0.4 }),
            );
            frame.position.set(0, screenY, -length / 2 + 0.06);
            scene.add(frame);

            const mediaPanel = new THREE.Mesh(
                new THREE.BoxGeometry(Math.min(width - 0.3, screenWidth + 0.8), Math.min(wallHeight - 0.4, screenHeight + 0.8), 0.05),
                new THREE.MeshStandardMaterial({ color: colors.panel, roughness: 0.72 }),
            );
            mediaPanel.position.set(0, screenY, -length / 2 + 0.028);
            scene.add(mediaPanel);

            const screen = new THREE.Mesh(
                new THREE.PlaneGeometry(screenWidth, screenHeight),
                new THREE.MeshBasicMaterial({ map: screenTexture() }),
            );
            screen.position.set(0, screenY, -length / 2 + 0.09);
            scene.add(screen);

            const cameraBar = new THREE.Mesh(
                new THREE.BoxGeometry(0.78, 0.12, 0.14),
                new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.35, metalness: 0.5 }),
            );
            cameraBar.position.set(0, screenY - screenHeight / 2 - 0.2, -length / 2 + 0.16);
            scene.add(cameraBar);

            const lens = new THREE.Mesh(
                new THREE.CylinderGeometry(0.052, 0.052, 0.035, 20),
                new THREE.MeshStandardMaterial({
                    color: 0x0ea5e9,
                    roughness: 0.18,
                    metalness: 0.25,
                    emissive: 0x0369a1,
                    emissiveIntensity: 0.45,
                }),
            );
            lens.rotation.x = Math.PI / 2;
            lens.position.set(0, cameraBar.position.y, cameraBar.position.z + 0.105);
            scene.add(lens);

            const lensRing = new THREE.Mesh(
                new THREE.TorusGeometry(0.058, 0.009, 8, 20),
                new THREE.MeshBasicMaterial({ color: 0x7dd3fc }),
            );
            lensRing.position.set(0, cameraBar.position.y, cameraBar.position.z + 0.102);
            scene.add(lensRing);

            const led = new THREE.Mesh(
                new THREE.SphereGeometry(0.013, 8, 8),
                new THREE.MeshBasicMaterial({ color: 0x22c55e }),
            );
            led.position.set(0.24, cameraBar.position.y + 0.025, cameraBar.position.z + 0.08);
            scene.add(led);

            const tableDepth = Math.min(Math.max(state.seats * 0.38, 1.4), Math.min(length * 0.6, 5.0));
            const tableWidth = Math.min(Math.max(width * 0.42, 1.05), 1.55);
            const tableTop = 0.74;

            const shape = new THREE.Shape();
            const r = 0.08;
            const hw = tableWidth / 2;
            const hd = tableDepth / 2;
            shape.moveTo(-hw + r, -hd);
            shape.lineTo(hw - r, -hd);
            shape.quadraticCurveTo(hw, -hd, hw, -hd + r);
            shape.lineTo(hw, hd - r);
            shape.quadraticCurveTo(hw, hd, hw - r, hd);
            shape.lineTo(-hw + r, hd);
            shape.quadraticCurveTo(-hw, hd, -hw, hd - r);
            shape.lineTo(-hw, -hd + r);
            shape.quadraticCurveTo(-hw, -hd, -hw + r, -hd);

            const tableGeometry = new THREE.ExtrudeGeometry(shape, {
                depth: 0.06,
                bevelEnabled: true,
                bevelSize: 0.008,
                bevelThickness: 0.008,
                bevelSegments: 2,
                curveSegments: 10,
            });
            tableGeometry.rotateX(-Math.PI / 2);

            const table = new THREE.Mesh(
                tableGeometry,
                new THREE.MeshStandardMaterial({ color: colors.table, roughness: 0.45, metalness: 0.08 }),
            );
            table.position.y = tableTop - 0.06;
            table.castShadow = true;
            scene.add(table);

            const legMaterial = new THREE.MeshStandardMaterial({ color: colors.metal, roughness: 0.45, metalness: 0.6 });
            const legGeometry = new THREE.CylinderGeometry(0.025, 0.025, tableTop - 0.08, 10);
            [[-1, -1], [-1, 1], [1, -1], [1, 1]].forEach(([sx, sz]) => {
                const leg = new THREE.Mesh(legGeometry, legMaterial);
                leg.position.set(sx * (tableWidth / 2 - 0.12), (tableTop - 0.08) / 2, sz * (tableDepth / 2 - 0.25));
                scene.add(leg);
            });

            const chairFabric = new THREE.MeshStandardMaterial({ color: colors.chair, roughness: 0.8 });
            const chairBackMaterial = new THREE.MeshStandardMaterial({ color: colors.chairBack, roughness: 0.82 });
            const chairLegMaterial = new THREE.MeshStandardMaterial({ color: colors.frame, roughness: 0.5, metalness: 0.45 });
            const visibleSeats = Math.min(20, state.seats);
            const perSide = Math.ceil(visibleSeats / 2);
            const seatSpacing = tableDepth / (perSide + 1);
            const chairWidth = Math.min(0.42, seatSpacing * 0.68);
            const chairDepth = 0.42;

            for (let i = 0; i < visibleSeats; i++) {
                const side = i < perSide ? -1 : 1;
                const indexInSide = i < perSide ? i : i - perSide;
                const countInSide = side === -1 ? perSide : visibleSeats - perSide;
                const z = -tableDepth / 2 + ((indexInSide + 1) * tableDepth) / (countInSide + 1);
                const chairX = side * (tableWidth / 2 + chairDepth / 2 + 0.08);

                const seat = new THREE.Mesh(new THREE.BoxGeometry(chairDepth, 0.07, chairWidth), chairFabric);
                seat.position.set(chairX, 0.47, z);
                scene.add(seat);

                const back = new THREE.Mesh(new THREE.BoxGeometry(0.07, 0.42, chairWidth), chairBackMaterial);
                back.position.set(chairX + side * (chairDepth / 2 - 0.025), 0.72, z);
                scene.add(back);

                [[-1, -1], [-1, 1], [1, -1], [1, 1]].forEach(([sx, sz]) => {
                    const leg = new THREE.Mesh(new THREE.CylinderGeometry(0.018, 0.018, 0.43, 8), chairLegMaterial);
                    leg.position.set(chairX + sx * (chairDepth / 2 - 0.07), 0.215, z + sz * (chairWidth / 2 - 0.07));
                    scene.add(leg);
                });
            }

            if (state.seats > 6) {
                const micMaterial = new THREE.MeshStandardMaterial({ color: 0xf59e0b, roughness: 0.4 });
                [-0.22, 0.22].forEach((z) => {
                    const mic = new THREE.Mesh(new THREE.CylinderGeometry(0.07, 0.07, 0.02, 16), micMaterial);
                    mic.position.set(0, tableTop + 0.02, z);
                    scene.add(mic);
                });
            }

            // Pintu di dinding samping agar skala ruangan terbaca.
            const doorZ = Math.min(length * 0.12, length / 2 - 0.9);
            const doorWidth = 0.92;
            const doorHeight = 2.08;
            const doorFrame = new THREE.Mesh(
                new THREE.BoxGeometry(0.05, doorHeight + 0.12, doorWidth + 0.14),
                new THREE.MeshStandardMaterial({ color: isDark() ? 0x0f172a : 0xf1f5f9, roughness: 0.6 }),
            );
            doorFrame.position.set(-width / 2 + 0.026, (doorHeight + 0.12) / 2, doorZ);
            scene.add(doorFrame);
            const doorPanel = new THREE.Mesh(
                new THREE.BoxGeometry(0.035, doorHeight, doorWidth),
                new THREE.MeshStandardMaterial({ color: colors.door, roughness: 0.7 }),
            );
            doorPanel.position.set(-width / 2 + 0.055, doorHeight / 2, doorZ);
            scene.add(doorPanel);

            if (width >= 3.4 && length >= 3.4) {
                const plantX = width / 2 - 0.55;
                const plantZ = -length / 2 + 0.7;
                const pot = new THREE.Mesh(
                    new THREE.CylinderGeometry(0.19, 0.15, 0.3, 16),
                    new THREE.MeshStandardMaterial({ color: colors.pot, roughness: 0.8 }),
                );
                pot.position.set(plantX, 0.15, plantZ);
                scene.add(pot);
                const leafMaterial = new THREE.MeshStandardMaterial({ color: colors.plant, roughness: 0.85 });
                [[0, 0.84, 0, 0.19], [0.13, 0.78, 0.05, 0.14], [-0.12, 0.8, -0.04, 0.14]].forEach(([dx, y, dz, size]) => {
                    const leaf = new THREE.Mesh(new THREE.IcosahedronGeometry(size, 0), leafMaterial);
                    leaf.position.set(plantX + dx, y, plantZ + dz);
                    scene.add(leaf);
                });
            }

            const hemisphere = new THREE.HemisphereLight(0xffffff, isDark() ? 0x334155 : 0xcbd5e1, 1.4);
            scene.add(hemisphere);
            const key = new THREE.DirectionalLight(0xffffff, 1.6);
            key.position.set(4, 8, 6);
            key.castShadow = true;
            key.shadow.mapSize.set(512, 512);
            key.shadow.camera.left = -10;
            key.shadow.camera.right = 10;
            key.shadow.camera.top = 10;
            key.shadow.camera.bottom = -10;
            scene.add(key);

            const camera = new THREE.PerspectiveCamera(34, 4 / 3, 0.1, 100);
            const distance = Math.max(width, length) * 0.95 + 1.8;
            camera.position.set(distance * 0.72, distance * 0.62, distance * 0.86);
            camera.lookAt(0, 0.95, 0);

            return { scene, camera };
        };

        cards.forEach((card) => {
            const state = {
                length: number(card.dataset.length, 5),
                width: number(card.dataset.width, 4),
                seats: number(card.dataset.seats, 6),
                wall: card.dataset.wall || null,
                cameras: 1,
            };

            const { scene, camera } = buildThumb(state);
            renderer.render(scene, camera);

            const img = card.querySelector('[data-vicon-card-img]');
            const fallback = card.querySelector('.vicon-thumb');
            if (img) {
                img.src = renderer.domElement.toDataURL('image/png');
                img.classList.remove('hidden');
            }
            if (fallback) fallback.classList.add('hidden');

            scene.traverse((object) => {
                if (object.geometry) object.geometry.dispose();
                if (object.material) {
                    (Array.isArray(object.material) ? object.material : [object.material]).forEach((material) => {
                        if (material.map) material.map.dispose();
                        material.dispose();
                    });
                }
            });
        });

        renderer.dispose();

        if (!window.__viconThumbThemeBound) {
            window.__viconThumbThemeBound = true;
            let lastDark = isDark();
            new MutationObserver(() => {
                if (isDark() === lastDark) return;
                lastDark = isDark();
                renderCardThumbnails();
            }).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        }
    };

    const boot = () => {
        document.querySelectorAll('[data-vicon-room-3d]').forEach((el) => {
            const wrapper = el.closest('[data-vicon-illustration]');
            const fallback = wrapper ? wrapper.querySelector('[data-vicon-fallback]') : null;
            const hint = wrapper ? wrapper.querySelector('[data-vicon-3d-hint]') : null;

            const api = createRoom(el);
            if (!api) {
                if (fallback) fallback.classList.remove('hidden');
                return;
            }

            el.classList.remove('hidden');
            if (fallback) fallback.classList.add('hidden');
            if (hint) hint.classList.remove('hidden');
        });
    };

    window.Vicon3D = {
        update(el, data) {
            if (!el) return;
            el.dataset.length = data.length;
            el.dataset.width = data.width;
            el.dataset.seats = data.seats;
            el.dataset.mics = data.mics;
            el.dataset.speakers = data.speakers || 0;
            el.dataset.dual = data.dual ? '1' : '0';
            el.dataset.displayQty = data.displayQty;
            el.dataset.displayIn = data.displayIn;
            el.dataset.ceiling = data.ceiling;
            el.dataset.cameras = data.cameras;
            el.dataset.wall = data.wall;
            el.dataset.device = data.device || '';
            el.dataset.roomType = data.roomType || '';
            el.dataset.micMode = data.micMode || 'table';
            const instance = instances.get(el);
            if (instance) instance.update(data);
        },
    };

    const start = () => {
        boot();
        renderCardThumbnails();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
</script>
