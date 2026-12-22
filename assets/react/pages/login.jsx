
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
        password: '',
        emailCode: '',
    });
    const [loginStage, setLoginStage] = useState('credentials');
    const [loginError, setLoginError] = useState('');
    const [submitting, setSubmitting] = useState(false);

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

    const submitLogin = async (loginForm) => {
        setSubmitting(true);
        setLoginError('');

        try {
            const response = await fetch('/api/login', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                credentials: 'include',
                body: JSON.stringify(loginForm),
            });

            const json = await response.json();

            if (!response.ok) {
                setLoginError(json.message ?? 'Connexion impossible.');
                return;
            }

            if (json.requiresEmailCode) {
                setLoginStage('code');
                return;
            }

            navigate('/', { replace: true });
        } catch {
            setLoginError('Impossible de joindre le serveur.');
        } finally {
            setSubmitting(false);
        }
    };

    const handleSubmit = (event) => {
        event.preventDefault();
        submitLogin(form);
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

                        {loginStage === 'code' && (
                            <div className="alert alert-info">
                                Un code à 6 chiffres a été envoyé à l’adresse email de votre compte.
                                Il expire dans 10 minutes.
                            </div>
                        )}

                        {loginStage === 'code' && (
                            <div className="row mb-3">
                                <label className="col-sm-4 col-form-label" htmlFor="email-code">
                                    Code reçu par email :
                                </label>
                                <div className="col-sm-8">
                                    <input
                                        className="form-control"
                                        value={form.emailCode}
                                        type="text"
                                        inputMode="numeric"
                                        pattern="[0-9]{6}"
                                        maxLength="6"
                                        autoComplete="one-time-code"
                                        name="emailCode"
                                        id="email-code"
                                        placeholder="123456"
                                        onChange={(e) => setForm({
                                            ...form,
                                            emailCode: e.target.value.replace(/\D/g, '').slice(0, 6),
                                        })}
                                        required
                                    />
                                </div>
                            </div>
                        )}

                        {loginError && <p className="text-danger text-center" role="alert">{loginError}</p>}
                    </div>

                    <div className="d-flex justify-content-center gap-3">
                        <button className="btn btn-primary" type="submit" disabled={submitting}>
                            {submitting ? 'Vérification...' : loginStage === 'credentials' ? 'Continuer' : 'Valider le code'}
                        </button>
                        {loginStage === 'code' && (
                            <button
                                className="btn btn-outline-light"
                                type="button"
                                disabled={submitting}
                                onClick={() => {
                                    setForm({ ...form, emailCode: '' });
                                    submitLogin({ ...form, emailCode: '' });
                                }}
                            >
                                Renvoyer le code
                            </button>
                        )}
                    </div>

                </form>
            </div>

        </section>
    );
}

export default Login;
