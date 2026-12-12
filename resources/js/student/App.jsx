import React, { useEffect, useState } from 'react';
import { App as F7App, View, Page } from 'framework7-react';
import api from './api';
import LoginPage from './pages/LoginPage';
import HomePage from './pages/HomePage';
import CheckInPage from './pages/CheckInPage';
import CoursesPage from './pages/CoursesPage';
import LeavePage from './pages/LeavePage';
import ProfilePage from './pages/ProfilePage';

const f7Params = {
    name: 'BELTEI Attendance',
    theme: 'auto',
    routes: [],
};

export default function App() {
    const [token, setToken] = useState(localStorage.getItem('student_token'));
    const [user, setUser] = useState(() => {
        try { return JSON.parse(localStorage.getItem('student_user')) || null; } catch { return null; }
    });
    const [tab, setTab] = useState(window.location.pathname.startsWith('/app/scan') ? 'scan' : 'home');

    useEffect(() => {
        if (!token) {
            setTab('login');
            return;
        }
        api.get('/auth/me').then(({ data }) => {
            setUser(data.user);
            localStorage.setItem('student_user', JSON.stringify(data.user));
        }).catch(() => {});
    }, []);

    const navigate = (name) => {
        setTab(name);
        window.history.pushState({}, '', name === 'home' ? '/app' : `/app/${name}`);
    };

    const login = (value) => {
        setToken(value.token);
        setUser(value.user);
        localStorage.setItem('student_token', value.token);
        localStorage.setItem('student_user', JSON.stringify(value.user));
        if (window.location.pathname.startsWith('/app/scan')) navigate('scan');
        else navigate('home');
    };

    const logout = async () => {
        try { await api.post('/auth/logout'); } catch {}
        localStorage.removeItem('student_token');
        localStorage.removeItem('student_user');
        setToken(null);
        setUser(null);
        navigate('login');
    };

    const PageView = () => {
        if (!token) return <LoginPage onLogin={login} />;
        if (tab === 'home') return <HomePage navigate={navigate} />;
        if (tab === 'scan') return <CheckInPage />;
        if (tab === 'courses') return <CoursesPage />;
        if (tab === 'leave') return <LeavePage />;
        if (tab === 'profile') return <ProfilePage user={user} onLogout={logout} onUserUpdated={(nextUser) => {
            setUser(nextUser);
            localStorage.setItem('student_user', JSON.stringify(nextUser));
        }} />;
        return <HomePage navigate={navigate} />;
    };

    return (
        <F7App {...f7Params}>
            <View main>
                <Page name="student-app" className="student-page">
                    <PageView />
                    {token && (
                        <nav className="student-bottom-nav" aria-label="ម៉ឺនុយចម្បង">
                            {[
                                ['home', '⌂', 'ទំព័រដើម'],
                                ['scan', '⌖', 'ស្កែន'],
                                ['courses', '▤', 'មុខវិជ្ជា'],
                                ['leave', '□', 'សុំច្បាប់'],
                                ['profile', '♙', 'គណនី'],
                            ].map(([name, icon, label]) => (
                                <button
                                    type="button"
                                    key={name}
                                    className={tab === name ? 'nav-item active' : 'nav-item'}
                                    onClick={() => navigate(name)}
                                >
                                    <span className="nav-icon" aria-hidden="true">{icon}</span>
                                    <span>{label}</span>
                                </button>
                            ))}
                        </nav>
                    )}
                </Page>
            </View>
        </F7App>
    );
}
