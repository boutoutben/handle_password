
import { useEffect, useRef, useState } from 'react';

import 'bootstrap/dist/css/bootstrap.min.css';
import '../assets/styles/Login.css';
import * as THREE from 'three';
import { useNavigate } from 'react-router';

function Login() {

    // Référence vers le conteneur HTML
    const containerRef = useRef(null);
    const navigate = useNavigate();

    const [form, setForm] = useState({
        email: '',
        password: ''
    });

    useEffect(() => {

        if (window.innerWidth <= 768) return;

        const container = containerRef.current;

        if (!container) return;

        // 1. Création de la scène
        const scene = new THREE.Scene();

        const light = new THREE.DirectionalLight(0xffffff, 3);
        light.position.set(3, 5, 5);
        scene.add(light);

        // Lumière d'ambiance
        const ambientLight = new THREE.AmbientLight(0xffffff, 1);
        scene.add(ambientLight);

        // Lumière colorée
        const pointLight = new THREE.PointLight(0x6366f1, 30);
        pointLight.position.set(-3, 2, 3);
        scene.add(pointLight);

        // 2. Création de la caméra
        const camera = new THREE.PerspectiveCamera(
            75,
            container.clientWidth / container.clientHeight,
            0.1,
            1000
        );

        camera.position.z = 5;

        // 3. Création du moteur de rendu
        const renderer = new THREE.WebGLRenderer({
            antialias: true,
            alpha: true
        });

        renderer.setSize(
            container.clientWidth,
            container.clientHeight
        );

        container.appendChild(renderer.domElement);

        // 4. Création du cube
        const geometry = new THREE.BoxGeometry();

        const material = new THREE.MeshBasicMaterial({
            color: 0x38BDF8
        });

        const cube = new THREE.Mesh(geometry, material);
        cube.scale.set(3, 3, 3);

        scene.add(cube);

        // 5. Animation
        let animationId;

        function animate() {
            animationId = requestAnimationFrame(animate);

            cube.rotation.x += 0.02;
            cube.rotation.y += 0.01;

            renderer.render(scene, camera);
        }

        animate();

        // 6. Adaptation à la taille de la fenêtre
        function handleResize() {

            const width = container.clientWidth2;
            const height = container.clientHeight2;

            camera.aspect = width / height;
            camera.updateProjectionMatrix();

            renderer.setSize(width, height);
        }

        window.addEventListener('resize', handleResize);

        // 7. Nettoyage lors du démontage du composant
        return () => {

            window.removeEventListener('resize', handleResize);

            cancelAnimationFrame(animationId);

            geometry.dispose();
            material.dispose();
            renderer.dispose();

            renderer.domElement.remove();
        };

    }, []);

    const handleSubmit = async (e) => {
        e.preventDefault();

        try {
            const response = await fetch('/api/login', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                credentials: 'include',
                body: JSON.stringify(form),
            });

            const data = await response.text();
            console.log('Statut HTTP login :', response.status);
            console.log('Réponse Symfony login :', data);

            const json = data ? JSON.parse(data) : null;
            console.log('JSON login :', json);

            if (!response.ok) {
                return;
            }

            // Vérification immédiate que le cookie de session est accepté et renvoyé
            const meResponse = await fetch('/api/me', {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                credentials: 'include',
            });

            const meData = await meResponse.text();
            navigate('/', { replace: true });
        } catch (error) {
            console.error('Erreur :', error);
        }
    };



    return (
        <section className="container-fluid my-5 text-white d-flex flex-column gap-4">
            <h1>Connexion</h1>

            <div
                ref={containerRef}
                id="three-container"
            ></div>

            <div className="mx-2">
                <form
                    className="border border-5 border-secondary rounded-4 px-3 py-5 d-flex flex-column gap-3 mx-auto w-100"
                    onSubmit={handleSubmit}
                >
                    <div className="container">

                        <div className="row mb-3">
                            <label className="col-sm-4 col-form-label" htmlFor="username">
                                Username ou email :
                            </label>

                            <div className="col-sm-8">
                                <input
                                    className="form-control"
                                    value={form.email}
                                    type="text"
                                    name="username"
                                    id="username"
                                    placeholder="email ou username ..."
                                    onChange={(e) => setForm({
                                        ...form,
                                        email: e.target.value
                                    })}
                                />
                            </div>
                        </div>

                        <div className="row mb-3">
                            <label className="col-sm-4 col-form-label" htmlFor="password">
                                Mot de passe :
                            </label>

                            <div className="col-sm-8">
                                <input
                                    className="form-control"
                                    type="password"
                                    value={form.password}
                                    name="password"
                                    id="password"
                                    placeholder="mot de passe ..."
                                    onChange={(e) => setForm({
                                        ...form,
                                        password: e.target.value
                                    })}
                                />
                            </div>
                        </div>

                    </div>

                    <button className="btn btn-primary d-block mx-auto" type="submit">
                        Se connecter
                    </button>

                </form>
            </div>

        </section>
    );
}

export default Login;
