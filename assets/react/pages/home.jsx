import React, { useEffect, useState } from 'react';
import 'bootstrap/dist/css/bootstrap.min.css';
import '../assets/styles/Home.css'
import { apiFetch, fetchCurrentUser } from '../components/auth';

function Home() {
    const [status, setStatus] = useState('loading'); // 'loading' | 'auth' | 'guest'
    const [user, setUser] = useState(null);
    const [passwords, setPasswords] = useState([]);
    const [passwordsStatus, setPasswordsStatus] = useState('loading');
    const [revealedIds, setRevealedIds] = useState([]);
    const [revealedPasswords, setRevealedPasswords] = useState({});
    const [pendingRevealId, setPendingRevealId] = useState(null);
    const [accountPassword, setAccountPassword] = useState('');
    const [revealError, setRevealError] = useState('');
    const [revealing, setRevealing] = useState(false);
    const [showCreateForm, setShowCreateForm] = useState(false);
    const [creating, setCreating] = useState(false);
    const [createError, setCreateError] = useState('');
    const [createForm, setCreateForm] = useState({
        websiteName: '',
        email: '',
        password: '',
        url: '',
    });

    useEffect(() => {
        let active = true;

        fetchCurrentUser()
            .then((currentUser) => {
                if (!active) return;
                if (currentUser) {
                    setUser(currentUser);
                    setStatus('auth');
                    return apiFetch('/api/passwords');
                } else {
                    setStatus('guest');
                    setPasswordsStatus('ready');
                }
                return null;
            })
            .then(async (response) => {
                if (!active || !response) return;
                if (!response.ok) {
                    setPasswordsStatus('error');
                    return;
                }
                const data = await response.json();
                setPasswords(data.passwords ?? []);
                setPasswordsStatus('ready');
            })
            .catch(() => {
                if (!active) return;
                setStatus('guest');
                setPasswordsStatus('error');
            });

        return () => {
            active = false;
        };
    }, []);

    const openRevealForm = (id) => {
        setPendingRevealId(id);
        setAccountPassword('');
        setRevealError('');
    };

    const hidePassword = (id) => {
        setRevealedIds((currentIds) => currentIds.filter((currentId) => currentId !== id));
        setRevealedPasswords((currentPasswords) => {
            const nextPasswords = { ...currentPasswords };
            delete nextPasswords[id];
            return nextPasswords;
        });
    };

    const revealPassword = async (event) => {
        event.preventDefault();
        if (!pendingRevealId) return;

        setRevealing(true);
        setRevealError('');

        try {
            const response = await fetch(`/api/passwords/${pendingRevealId}/reveal`, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
                credentials: 'include',
                body: JSON.stringify({ accountPassword }),
            });
            const data = await response.json();

            if (!response.ok) {
                setRevealError(data.message ?? 'Impossible de vérifier le mot de passe.');
                return;
            }

            setRevealedIds((currentIds) =>
                currentIds.includes(pendingRevealId)
                    ? currentIds
                    : [...currentIds, pendingRevealId]
            );
            setRevealedPasswords((currentPasswords) => ({
                ...currentPasswords,
                [pendingRevealId]: data.password,
            }));
            setPendingRevealId(null);
            setAccountPassword('');
        } catch {
            setRevealError('Impossible de joindre le serveur.');
        } finally {
            setRevealing(false);
        }
    };

    const createPassword = async (event) => {
        event.preventDefault();
        setCreating(true);
        setCreateError('');

        try {
            const response = await apiFetch('/api/passwords', {
                method: 'POST',
                body: JSON.stringify(createForm),
            });
            if (!response) return;

            const data = await response.json();
            if (!response.ok) {
                setCreateError(
                    [data.message, ...(data.errors ?? [])].filter(Boolean).join(' ')
                    || 'Impossible d’ajouter le mot de passe.'
                );
                return;
            }

            setPasswords((currentPasswords) => [...currentPasswords, data.password]);
            setCreateForm({ websiteName: '', email: '', password: '', url: '' });
            setShowCreateForm(false);
        } catch {
            setCreateError('Impossible de joindre le serveur.');
        } finally {
            setCreating(false);
        }
    };

    const displayName =  user?.username;
    return (
        <section className="container-fluid my-5 text-white">
            <h1 className="display-4 text-center custom-title mb-4">
                Bienvenue {status == 'auth' ? displayName : ''} sur Handle Password
            </h1>

            <button
                type="button"
                className="btn btn-custom-primary rounded-4 px-4 py-2 fs-5 d-block mx-auto"
                onClick={() => {
                    setShowCreateForm(true);
                    setCreateError('');
                }}
            >
                Ajouter
            </button>

            {status === 'auth' && (
                <div className="password-list mx-auto mt-5">
                    <h2 className="h4 mb-3">Mes mots de passe</h2>

                    {passwordsStatus === 'loading' && <p>Chargement...</p>}
                    {passwordsStatus === 'error' && (
                        <p className="text-danger">Impossible de charger les mots de passe.</p>
                    )}
                    {passwordsStatus === 'ready' && passwords.length === 0 && (
                        <p>Aucun mot de passe enregistré.</p>
                    )}

                    {passwordsStatus === 'ready' && passwords.length > 0 && (
                        <div className="table-responsive">
                            <table className="table table-dark table-striped align-middle">
                                <thead>
                                    <tr>
                                        <th>Site</th>
                                        <th>Email</th>
                                        <th>Mot de passe</th>
                                        <th>URL</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {passwords.map((password) => (
                                        <tr key={password.id}>
                                            <td>{password.websiteName}</td>
                                            <td>{password.email}</td>
                                            <td>
                                                <span className="me-2 font-monospace">
                                                    {revealedIds.includes(password.id)
                                                        ? revealedPasswords[password.id]
                                                        : '••••••••'}
                                                </span>
                                                <button
                                                    type="button"
                                                    className="btn btn-sm btn-outline-light"
                                                    onClick={() => revealedIds.includes(password.id)
                                                        ? hidePassword(password.id)
                                                        : openRevealForm(password.id)}
                                                >
                                                    {revealedIds.includes(password.id) ? 'Masquer' : 'Voir'}
                                                </button>
                                            </td>
                                            <td>
                                                {password.url ? (
                                                    <a
                                                        href={password.url}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="text-info"
                                                    >
                                                        Ouvrir
                                                    </a>
                                                ) : (
                                                    '-'
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {pendingRevealId && (
                        <div className="reveal-password-dialog mt-3">
                            <form onSubmit={revealPassword} className="d-flex flex-column gap-3">
                                <label htmlFor="account-password" className="fw-semibold">
                                    Mot de passe de votre compte
                                </label>
                                <input
                                    id="account-password"
                                    type="password"
                                    className="form-control"
                                    value={accountPassword}
                                    onChange={(event) => setAccountPassword(event.target.value)}
                                    autoFocus
                                    required
                                />
                                {revealError && (
                                    <p className="text-danger mb-0">{revealError}</p>
                                )}
                                <div className="d-flex gap-2">
                                    <button
                                        type="submit"
                                        className="btn btn-custom-primary"
                                        disabled={revealing}
                                    >
                                        {revealing ? 'Vérification...' : 'Afficher'}
                                    </button>
                                    <button
                                        type="button"
                                        className="btn btn-outline-light"
                                        onClick={() => {
                                            setPendingRevealId(null);
                                            setAccountPassword('');
                                            setRevealError('');
                                        }}
                                    >
                                        Annuler
                                    </button>
                                </div>
                            </form>
                        </div>
                    )}

                    {showCreateForm && (
                        <div className="reveal-password-dialog mt-3">
                            <h3 className="h5 mb-3">Ajouter un mot de passe</h3>
                            <form onSubmit={createPassword} className="d-flex flex-column gap-3">
                                <div>
                                    <label htmlFor="website-name" className="form-label">Site</label>
                                    <input
                                        id="website-name"
                                        className="form-control"
                                        value={createForm.websiteName}
                                        onChange={(event) => setCreateForm({
                                            ...createForm,
                                            websiteName: event.target.value,
                                        })}
                                        minLength="2"
                                        maxLength="100"
                                        required
                                    />
                                </div>
                                <div>
                                    <label htmlFor="website-email" className="form-label">Email</label>
                                    <input
                                        id="website-email"
                                        type="email"
                                        className="form-control"
                                        value={createForm.email}
                                        onChange={(event) => setCreateForm({
                                            ...createForm,
                                            email: event.target.value,
                                        })}
                                        maxLength="255"
                                        required
                                    />
                                </div>
                                <div>
                                    <label htmlFor="website-password" className="form-label">Mot de passe</label>
                                    <input
                                        id="website-password"
                                        type="password"
                                        className="form-control"
                                        value={createForm.password}
                                        onChange={(event) => setCreateForm({
                                            ...createForm,
                                            password: event.target.value,
                                        })}
                                        maxLength="1024"
                                        required
                                    />
                                </div>
                                <div>
                                    <label htmlFor="website-url" className="form-label">URL HTTPS</label>
                                    <input
                                        id="website-url"
                                        type="url"
                                        className="form-control"
                                        value={createForm.url}
                                        onChange={(event) => setCreateForm({
                                            ...createForm,
                                            url: event.target.value,
                                        })}
                                        maxLength="255"
                                        pattern="https://.*"
                                        placeholder="https://example.com"
                                        required
                                    />
                                </div>
                                {createError && <p className="text-danger mb-0">{createError}</p>}
                                <div className="d-flex gap-2">
                                    <button
                                        type="submit"
                                        className="btn btn-custom-primary"
                                        disabled={creating}
                                    >
                                        {creating ? 'Ajout...' : 'Enregistrer'}
                                    </button>
                                    <button
                                        type="button"
                                        className="btn btn-outline-light"
                                        onClick={() => setShowCreateForm(false)}
                                    >
                                        Annuler
                                    </button>
                                </div>
                            </form>
                        </div>
                    )}
                </div>
            )}
        </section>
    );
}

export default Home;
