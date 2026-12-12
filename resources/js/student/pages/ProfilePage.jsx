import React, { useRef, useState } from 'react';
import { Card, Block, Button } from 'framework7-react';
import api from '../api';

export default function ProfilePage({ user, onLogout, onUserUpdated }) {
    const inputRef = useRef(null);
    const [preview, setPreview] = useState(user?.profile_photo_url || null);
    const [message, setMessage] = useState('');
    const [loading, setLoading] = useState(false);

    const upload = async (event) => {
        const file = event.target.files?.[0];
        if (!file) return;
        setPreview(URL.createObjectURL(file));
        setLoading(true);
        setMessage('');
        const form = new FormData();
        form.append('photo', file);
        try {
            const { data } = await api.post('/profile/photo', form, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            onUserUpdated(data.user);
            setPreview(data.user.profile_photo_url);
            setMessage(data.message);
        } catch (e) {
            setMessage(e.response?.data?.message || 'មិនអាចបញ្ចូលរូបបាន');
        } finally {
            setLoading(false);
        }
    };

    const removePhoto = async () => {
        setLoading(true);
        try {
            const { data } = await api.delete('/profile/photo');
            onUserUpdated(data.user);
            setPreview(null);
            setMessage(data.message);
        } catch (e) {
            setMessage(e.response?.data?.message || 'មិនអាចលុបរូបបាន');
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="phone-shell">
            <div className="app-header"><h1>គណនី</h1></div>
            <Card className="profile-card">
                {preview
                    ? <img className="profile-photo" src={preview} alt={user?.name} />
                    : <div className="avatar">{user?.name?.charAt(0) || 'N'}</div>}
                <h2>{user?.name}</h2>
                <p>{user?.code || 'និស្សិត'}</p>
                <p>{user?.email}</p>
                <input ref={inputRef} type="file" accept="image/jpeg,image/png,image/webp" onChange={upload} hidden />
                <div className="profile-actions">
                    <Button fill className="gold-button" disabled={loading} onClick={() => inputRef.current?.click()}>
                        {preview ? 'ផ្លាស់ប្តូររូប' : 'បញ្ចូលរូបប្រូហ្វាល់'}
                    </Button>
                    {preview && <Button fill color="red" disabled={loading} onClick={removePhoto}>លុបរូប</Button>}
                </div>
                {message && <p className="profile-message">{message}</p>}
            </Card>
            <Block><Button large fill color="red" onClick={onLogout}>ចាកចេញ</Button></Block>
        </div>
    );
}
