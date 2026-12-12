import React, { useEffect, useRef, useState } from 'react';
import { Block, Card, Button, List, ListInput, ListItem } from 'framework7-react';
import { Html5Qrcode } from 'html5-qrcode';
import api from '../api';

function getFingerprint() {
    const raw = [navigator.userAgent, `${screen.width}x${screen.height}`, screen.colorDepth, navigator.language, Intl.DateTimeFormat().resolvedOptions().timeZone, navigator.hardwareConcurrency || ''].join('|');
    let hash = 0;
    for (let i = 0; i < raw.length; i++) { hash = ((hash << 5) - hash) + raw.charCodeAt(i); hash |= 0; }
    let id = localStorage.getItem('bfp');
    if (!id) { id = Math.random().toString(36).slice(2) + Date.now().toString(36); localStorage.setItem('bfp', id); }
    return `${id}.${hash}`;
}

export default function CheckInPage() {
    const params = new URLSearchParams(window.location.search);
    const [sessionId, setSessionId] = useState(params.get('s') || '');
    const [code, setCode] = useState(params.get('c') || '');
    const [coords, setCoords] = useState({});
    const [geoText, setGeoText] = useState('កំពុងស្នើសុំទីតាំង…');
    const [message, setMessage] = useState('');
    const [error, setError] = useState(false);
    const [sessions, setSessions] = useState([]);
    const scannerRef = useRef(null);

    useEffect(() => {
        api.get('/sessions/open').then(({ data }) => setSessions(data.sessions)).catch(() => {});
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition((pos) => {
                setCoords({ lat: pos.coords.latitude, lng: pos.coords.longitude });
                setGeoText('បានកំណត់ទីតាំងរួចរាល់ ✓');
            }, () => {
                setGeoText('មិនអាចទាញទីតាំងបាន (សូមអនុញ្ញាត Location)');
            });
        }
        const scanner = new Html5Qrcode('qr-reader');
        scannerRef.current = scanner;
        return () => {
            if (scanner.isScanning) scanner.stop().catch(() => {});
        };
    }, []);

    const startScanner = async () => {
        setMessage('');
        setError(false);
        if (!window.isSecureContext) {
            setError(true);
            setMessage('កាមេរ៉ាត្រូវការជួប HTTPS (Secure)។ សូមប្រើវេបសាយតាម HTTPS ឬ localhost');
            return;
        }
        if (!navigator.mediaDevices?.getUserMedia) {
            setError(true);
            setMessage('Browser នេះមិនគាំទ្រ Camera Stream។ សូមប្រើ Safari/Chrome ឬបញ្ចូលកូដ ៦ ខ្ទង់');
            return;
        }
        try {
            const cameras = await Html5Qrcode.getCameras();
            if (!cameras?.length) throw new Error('NO_CAMERA');
            const rear = cameras.find((camera) => /back|rear|environment/i.test(camera.label)) || cameras[cameras.length - 1];
            await scannerRef.current.start(
                rear.id,
                { fps: 10, qrbox: 250 },
                (text) => {
                    try {
                        const url = new URL(text, window.location.origin);
                        const s = url.searchParams.get('s');
                        const c = url.searchParams.get('c');
                        if (s) setSessionId(s);
                        if (c) setCode(c);
                        setMessage('បានស្កែន QR រួចរាល់');
                        scannerRef.current.stop().catch(() => {});
                    } catch {}
                },
                () => {}
            );
        } catch (e) {
            setError(true);
            if (e?.name === 'NotAllowedError' || e?.name === 'PermissionDeniedError') {
                setMessage('បានបដិសេធកាមេរ៉ា។ សូមបើក Settings > Safari/Browser > Camera ហើយអនុញ្ញាតសម្រាប់ទំព័រនេះ');
            } else if (e?.message === 'NO_CAMERA') {
                setMessage('រកមិនឃើញកាមេរ៉ា។ សូមប្រើ Chrome/Safari ឬបញ្ចូលកូដ ៦ ខ្ទង់');
            } else {
                setMessage(`មិនអាចបើកកាមេរ៉ាបានទេ: ${e?.message || 'Unknown error'}`);
            }
        }
    };

    const submit = async (event) => {
        event.preventDefault();
        setMessage('');
        setError(false);
        try {
            const { data } = await api.post('/scan/check-in', {
                session_id: sessionId,
                code,
                lat: coords.lat,
                lng: coords.lng,
                fp: getFingerprint(),
            });
            setMessage(data.message || 'បានកត់វត្តមានដោយជោគជ័យ ✓');
        } catch (e) {
            setError(true);
            setMessage(e.response?.data?.message || 'ការកត់វត្តមានបរាជ័យ');
        }
    };

    return (
        <div className="phone-shell">
            <div className="app-header"><h1>កត់វត្តមាន</h1></div>
            {message && <Card className={error ? 'error-card' : 'success-card'}>{message}</Card>}
            <div id="qr-reader" className="qr-reader"></div>
            <Block>
                <button type="button" className="qr-action-button navy" onClick={startScanner}>ស្កែន QR Camera</button>
            </Block>
            <form onSubmit={submit}>
                <List>
                    {sessions.length > 0 && (
                        <ListItem title="ជ្រើសរើសវគ្គ" smartSelect smartSelectParams={{ openIn: 'popover' }}>
                            <select value={sessionId} onChange={(e) => setSessionId(e.target.value)}>
                                <option value="">ជ្រើសរើស</option>
                                {sessions.map((session) => <option key={session.id} value={session.id}>{session.course?.name} — {session.title}</option>)}
                            </select>
                        </ListItem>
                    )}
                    <ListInput label="លេខសម្គាល់វគ្គ" type="number" value={sessionId} onInput={(e) => setSessionId(e.target.value)} required />
                    <ListInput label="កូដ ៦ ខ្ទង់" type="text" inputmode="numeric" maxlength={6} value={code} onInput={(e) => setCode(e.target.value.replace(/\D/g, '').slice(0, 6))} required />
                </List>
                <Block><div className="geo-text">{geoText}</div></Block>
                <Block><Button type="submit" fill large className="gold-button">បញ្ជាក់វត្តមាន</Button></Block>
            </form>
        </div>
    );
}
