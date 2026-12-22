import React, { useEffect, useState } from 'react';
import 'bootstrap/dist/css/bootstrap.min.css';
import '../assets/styles/Home.css'
import { fetchCurrentUser } from '../components/auth';

function Home() {
    const [status, setStatus] = useState('loading'); // 'loading' | 'auth' | 'guest'
    const [user, setUser] = useState(null);

    useEffect(() => {
        let active = true;

        fetchCurrentUser()
            .then((currentUser) => {
                if (!active) return;
                if (currentUser) {
                    setUser(currentUser);
                    setStatus('auth');
                } else {
                    setStatus('guest');
                }
            })
            .catch(() => {
                if (active) setStatus('guest');
            });

        return () => {
            active = false;
        };
    }, []);

    const displayName =  user?.username;
    return (
        <section className="container-fluid my-5 text-white">
            <h1 className="display-4 text-center custom-title mb-4">
                Bienvenue {status == 'auth' ? displayName : ''} sur Handle Password
            </h1>
            
            <button className="btn btn-custom-primary rounded-4 px-4 py-2 fs-5 d-block mx-auto">
                Ajouter
            </button>
        </section>
    );
}

export default Home;
