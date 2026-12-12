import React, { useState } from 'react';
import { Block, Card, Button } from 'framework7-react';
import api from '../api';

export default function LoginPage({ onLogin }) {
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(false);

    const submit = async (event) => {
        event.preventDefault();
        setLoading(true);
        setError('');
        try {
            const { data } = await api.post('/auth/login', { email, password });
            onLogin(data);
        } catch (e) {
            setError(e.response?.data?.message || 'មិនអាចចូលប្រព័ន្ធបានទេ');
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="phone-shell login-shell">
            <div className="login-brand">
                <img src="/images/beltei-logo.png" alt="BELTEI" />
                <h1>ចូលប្រព័ន្ធ</h1>
                <p>BELTEI Attendance</p>
            </div>
            {error && <Card className="error-card">{error}</Card>}
            <form onSubmit={submit}>
                <div className="login-fields">
                    <label>
                        <span>អ៊ីមែល</span>
                        <input type="email" value={email} onChange={(e) => setEmail(e.target.value)} placeholder="name@beltei.edu.kh" required />
                    </label>
                    <label>
                        <span>ពាក្យសម្ងាត់</span>
                        <input type="password" value={password} onChange={(e) => setPassword(e.target.value)} placeholder="••••••••" required />
                    </label>
                </div>
                <Block>
                    <Button type="submit" fill large className="gold-button" disabled={loading}>
                        {loading ? 'កំពុងចូល...' : 'ចូលប្រព័ន្ធ'}
                    </Button>
                </Block>
            </form>
        </div>
    );
}
