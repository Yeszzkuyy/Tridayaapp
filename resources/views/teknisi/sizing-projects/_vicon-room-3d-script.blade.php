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

    const palette = () => isDark()
        ? { floor: 0x334155, table: 0x475569, chair: 0x94a3b8, wall: 0x64748b, accent: 0x38bdf8, screen: 0x020617, frame: 0x0f172a, metal: 0x94a3b8, line: 0x64748b }
        : { floor: 0xe2e8f0, table: 0xf8fafc, chair: 0x94a3b8, wall: 0xcbd5e1, accent: 0x0284c7, screen: 0x0f172a, frame: 0x1e293b, metal: 0x64748b, line: 0xcbd5e1 };

    const number = (value, fallback) => {
        const n = Number(value);
        return Number.isFinite(n) ? n : fallback;
    };

    const readData = (el) => ({
        length: Math.max(2, number(el.dataset.length, 6)),
        width: Math.max(2, number(el.dataset.width, 4)),
        seats: Math.max(1, number(el.dataset.seats, 6)),
        mics: Math.max(0, number(el.dataset.mics, 0)),
        dual: el.dataset.dual === '1',
        displayQty: Math.max(1, number(el.dataset.displayQty, el.dataset.dual === '1' ? 2 : 1)),
        displayIn: Math.max(32, number(el.dataset.displayIn, 65)),
        ceiling: Math.max(2.2, number(el.dataset.ceiling, 3)),
    });

    const disposeGroup = (group) => {
        group.traverse((object) => {
            if (object.geometry) object.geometry.dispose();
            if (object.material) {
                (Array.isArray(object.material) ? object.material : [object.material]).forEach((material) => material.dispose());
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

        const target = new THREE.Vector3(0, 0.95, 0);
        let theta = 0.5;
        let phi = 1.12;
        let radius = 12;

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

        const fit = (resetView) => {
            const maxDim = Math.max(state.length, state.width);
            const distance = (maxDim / 2) / Math.tan(THREE.MathUtils.degToRad(camera.fov / 2)) * 0.94;
            radius = Math.max(6.5, distance);
            if (resetView) {
                theta = 0.55;
                phi = 1.02;
            }
            placeCamera();
        };

        const screenMaterial = () => new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.35, metalness: 0.1, emissive: 0x0b1220, emissiveIntensity: 0.6 });

        const rebuild = (resetView) => {
            const colors = palette();
            disposeGroup(group);

            if (hemisphereLight) hemisphereLight.intensity = isDark() ? 1.7 : 1.1;
            if (keyLight) keyLight.intensity = isDark() ? 1.9 : 1.4;
            if (fillLight) fillLight.intensity = isDark() ? 0.6 : 0.35;

            const length = state.length;
            const width = state.width;
            const wallHeight = Math.min(Math.max(state.ceiling, 2.4), 3.6);

            // Lantai + garis denah.
            const floor = new THREE.Mesh(
                new THREE.PlaneGeometry(width, length),
                new THREE.MeshStandardMaterial({ color: colors.floor, roughness: 0.95, metalness: 0 }),
            );
            floor.rotation.x = -Math.PI / 2;
            floor.position.y = 0;
            floor.receiveShadow = true;
            group.add(floor);

            const lineMaterial = new THREE.LineBasicMaterial({ color: colors.line, transparent: true, opacity: 0.55 });
            const outlinePoints = [
                new THREE.Vector3(-width / 2, 0.01, -length / 2),
                new THREE.Vector3(width / 2, 0.01, -length / 2),
                new THREE.Vector3(width / 2, 0.01, length / 2),
                new THREE.Vector3(-width / 2, 0.01, length / 2),
            ];
            group.add(new THREE.LineLoop(new THREE.BufferGeometry().setFromPoints(outlinePoints), lineMaterial));

            const gridPoints = [];
            for (let x = -width / 2 + 1; x < width / 2; x += 1) {
                gridPoints.push(new THREE.Vector3(x, 0.005, -length / 2), new THREE.Vector3(x, 0.005, length / 2));
            }
            for (let z = -length / 2 + 1; z < length / 2; z += 1) {
                gridPoints.push(new THREE.Vector3(-width / 2, 0.005, z), new THREE.Vector3(width / 2, 0.005, z));
            }
            group.add(new THREE.LineSegments(new THREE.BufferGeometry().setFromPoints(gridPoints), new THREE.LineBasicMaterial({ color: colors.line, transparent: true, opacity: 0.22 })));

            // Dinding belakang + kiri (model potongan).
            const wallMaterial = new THREE.MeshStandardMaterial({ color: colors.wall, transparent: true, opacity: 0.28, roughness: 0.9, side: THREE.DoubleSide, depthWrite: false });
            const backWall = new THREE.Mesh(new THREE.PlaneGeometry(width, wallHeight), wallMaterial);
            backWall.position.set(0, wallHeight / 2, -length / 2);
            group.add(backWall);

            const sideWall = new THREE.Mesh(new THREE.PlaneGeometry(length, wallHeight), wallMaterial);
            sideWall.rotation.y = Math.PI / 2;
            sideWall.position.set(-width / 2, wallHeight / 2, 0);
            group.add(sideWall);

            // Layar di dinding belakang.
            const physicalWidth = state.displayIn * 0.0254 * 16 / Math.hypot(16, 9);
            const physicalHeight = physicalWidth * 9 / 16;
            const gap = 0.08;
            const totalWidth = physicalWidth * state.displayQty + gap * (state.displayQty - 1);
            const maxWidth = Math.max(0.6, width - 0.5);
            const scale = totalWidth > maxWidth ? maxWidth / totalWidth : 1;
            const screenWidth = physicalWidth * scale;
            const screenHeight = physicalHeight * scale;
            const screenY = Math.min(1.65, wallHeight - screenHeight / 2 - 0.25);
            let screenX = -(screenWidth * state.displayQty + gap * (state.displayQty - 1)) / 2;

            for (let i = 0; i < state.displayQty; i++) {
                const frame = new THREE.Mesh(
                    new THREE.BoxGeometry(screenWidth + 0.06, screenHeight + 0.06, 0.05),
                    new THREE.MeshStandardMaterial({ color: colors.frame, roughness: 0.5, metalness: 0.4 }),
                );
                frame.position.set(screenX + screenWidth / 2, screenY, -length / 2 + 0.06);
                frame.castShadow = true;
                group.add(frame);

                const screen = new THREE.Mesh(new THREE.PlaneGeometry(screenWidth, screenHeight), screenMaterial());
                screen.position.set(screenX + screenWidth / 2, screenY, -length / 2 + 0.09);
                group.add(screen);

                screenX += screenWidth + gap;
            }

            // Kamera di atas layar.
            const cameraBar = new THREE.Mesh(
                new THREE.BoxGeometry(0.34, 0.09, 0.1),
                new THREE.MeshStandardMaterial({ color: colors.frame, roughness: 0.4, metalness: 0.5 }),
            );
            cameraBar.position.set(0, Math.min(wallHeight - 0.18, screenY + screenHeight / 2 + 0.24), -length / 2 + 0.18);
            cameraBar.castShadow = true;
            group.add(cameraBar);

            const lens = new THREE.Mesh(
                new THREE.CylinderGeometry(0.025, 0.025, 0.02, 16),
                new THREE.MeshStandardMaterial({ color: colors.accent, roughness: 0.2, metalness: 0.2, emissive: colors.accent, emissiveIntensity: 0.35 }),
            );
            lens.rotation.x = Math.PI / 2;
            lens.position.set(0, cameraBar.position.y, cameraBar.position.z + 0.06);
            group.add(lens);

            // Meja memanjang ke arah layar (vertikal pada denah).
            const tableDepth = Math.min(Math.max(state.seats * 0.30, 1.4), Math.min(length * 0.6, 5.0));
            const tableWidth = Math.min(width * 0.34, 1.2);
            const tableTop = 0.74;
            const tableTopMesh = new THREE.Mesh(
                new THREE.BoxGeometry(tableWidth, 0.07, tableDepth),
                new THREE.MeshStandardMaterial({ color: colors.table, roughness: 0.55, metalness: 0.05 }),
            );
            tableTopMesh.position.set(0, tableTop, 0);
            tableTopMesh.castShadow = true;
            tableTopMesh.receiveShadow = true;
            group.add(tableTopMesh);

            const legMaterial = new THREE.MeshStandardMaterial({ color: colors.metal, roughness: 0.7, metalness: 0.3 });
            [-1, 1].forEach((side) => {
                const leg = new THREE.Mesh(new THREE.BoxGeometry(tableWidth * 0.7, tableTop, 0.08), legMaterial);
                leg.position.set(0, tableTop / 2, side * (tableDepth / 2 - 0.18));
                leg.castShadow = true;
                group.add(leg);
            });

            // Kursi di sisi kiri dan kanan meja, berjajar dari depan ke belakang.
            const visibleSeats = Math.min(20, state.seats);
            const perSide = Math.ceil(visibleSeats / 2);
            const chairMaterial = new THREE.MeshStandardMaterial({ color: colors.chair, roughness: 0.8, metalness: 0.05 });
            const chairWidth = visibleSeats > 14 ? 0.34 : 0.4;
            const seatGeometry = new THREE.BoxGeometry(chairWidth, 0.06, chairWidth);
            const backGeometry = new THREE.BoxGeometry(0.05, 0.42, chairWidth);

            for (let i = 0; i < visibleSeats; i++) {
                const side = i < perSide ? -1 : 1;
                const indexInSide = i < perSide ? i : i - perSide;
                const countInSide = side === -1 ? perSide : visibleSeats - perSide;
                const z = -tableDepth / 2 + ((indexInSide + 1) * tableDepth) / (countInSide + 1);
                const x = side * (tableWidth / 2 + 0.35);

                const seat = new THREE.Mesh(seatGeometry, chairMaterial);
                seat.position.set(x, 0.46, z);
                seat.castShadow = true;
                group.add(seat);

                const back = new THREE.Mesh(backGeometry, chairMaterial);
                back.position.set(x + side * 0.2, 0.68, z);
                back.castShadow = true;
                group.add(back);
            }

            // Mikrofon meja di garis tengah, dari depan ke belakang.
            if (state.mics > 0) {
                const count = Math.min(4, state.mics);
                const micMaterial = new THREE.MeshStandardMaterial({ color: 0xf59e0b, roughness: 0.5, metalness: 0.2 });
                for (let i = 0; i < count; i++) {
                    const mic = new THREE.Mesh(new THREE.CylinderGeometry(0.09, 0.09, 0.025, 24), micMaterial);
                    const z = -tableDepth / 2 + ((i + 1) * tableDepth) / (count + 1);
                    mic.position.set(0, tableTop + 0.05, z);
                    mic.castShadow = true;
                    group.add(mic);
                }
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

        // Orbit sederhana: geser untuk memutar, scroll untuk zoom.
        let dragging = false;
        let lastX = 0;
        let lastY = 0;

        renderer.domElement.addEventListener('pointerdown', (event) => {
            dragging = true;
            lastX = event.clientX;
            lastY = event.clientY;
            renderer.domElement.style.cursor = 'grabbing';
            renderer.domElement.setPointerCapture(event.pointerId);
        });
        renderer.domElement.addEventListener('pointermove', (event) => {
            if (!dragging) return;
            const dx = event.clientX - lastX;
            const dy = event.clientY - lastY;
            lastX = event.clientX;
            lastY = event.clientY;
            theta -= dx * 0.007;
            phi = Math.min(1.42, Math.max(0.38, phi - dy * 0.006));
            placeCamera();
            renderer.render(scene, camera);
        });
        const stopDrag = (event) => {
            dragging = false;
            renderer.domElement.style.cursor = 'grab';
            if (event && renderer.domElement.hasPointerCapture(event.pointerId)) {
                renderer.domElement.releasePointerCapture(event.pointerId);
            }
        };
        renderer.domElement.addEventListener('pointerup', stopDrag);
        renderer.domElement.addEventListener('pointercancel', stopDrag);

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

    const boot = () => {
        document.querySelectorAll('[data-vicon-room-3d]').forEach((el) => {
            const wrapper = el.closest('[data-vicon-illustration]');
            const fallback = wrapper ? wrapper.querySelector('[data-vicon-fallback]') : null;
            const hint = wrapper ? wrapper.querySelector('[data-vicon-3d-hint]') : null;

            const api = createRoom(el);
            if (!api) return;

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
            el.dataset.dual = data.dual ? '1' : '0';
            el.dataset.displayQty = data.displayQty;
            el.dataset.displayIn = data.displayIn;
            el.dataset.ceiling = data.ceiling;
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
