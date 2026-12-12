import React, { useEffect, useState } from 'react';
import { Block, BlockTitle, Card, Button, List, ListInput, ListItem } from 'framework7-react';
import api from '../api';

export default function LeavePage() {
    const [courses, setCourses] = useState([]);
    const [leaves, setLeaves] = useState([]);
    const [form, setForm] = useState({ course_id: '', date_from: '', date_to: '', reason: '' });
    const [message, setMessage] = useState('');

    const load = () => {
        api.get('/student/courses').then(({ data }) => setCourses(data.courses));
        api.get('/leaves').then(({ data }) => setLeaves(data.leaves));
    };
    useEffect(load, []);

    const submit = async (event) => {
        event.preventDefault();
        setMessage('');
        try {
            await api.post('/leaves', form);
            setForm({ course_id: '', date_from: '', date_to: '', reason: '' });
            setMessage('បានផ្ញើសំណើច្បាប់');
            load();
        } catch (e) {
            setMessage(e.response?.data?.message || 'មិនអាចផ្ញើសំណើបាន');
        }
    };

    const statusLabel = (status) => status === 'approved' ? 'អនុម័ត' : status === 'rejected' ? 'បដិសេធ' : 'រង់ចាំ';

    return (
        <div className="phone-shell">
            <div className="app-header"><h1>សំណើច្បាប់</h1></div>
            {message && <Card className="success-card">{message}</Card>}
            <form onSubmit={submit}>
                <List>
                    <ListItem title="មុខវិជ្ជា" smartSelect smartSelectParams={{ openIn: 'popover' }}>
                        <select value={form.course_id} onChange={(e) => setForm({ ...form, course_id: e.target.value })} required>
                            <option value="">ជ្រើសរើសមុខវិជ្ជា</option>
                            {courses.map((course) => <option key={course.id} value={course.id}>{course.name}</option>)}
                        </select>
                    </ListItem>
                    <ListInput label="ពីកាលបរិច្ឆេទ" type="date" value={form.date_from} onInput={(e) => setForm({ ...form, date_from: e.target.value })} required />
                    <ListInput label="ទៅកាលបរិច្ឆេទ" type="date" value={form.date_to} onInput={(e) => setForm({ ...form, date_to: e.target.value })} required />
                    <ListInput label="មូលហេតុ" type="textarea" value={form.reason} onInput={(e) => setForm({ ...form, reason: e.target.value })} required maxlength={500} />
                </List>
                <Block><Button type="submit" fill large className="gold-button">ផ្ញើសំណើ</Button></Block>
            </form>
            <BlockTitle>បញ្ជីសំណើ</BlockTitle>
            {leaves.map((leave) => (
                <Card key={leave.id} className="history-row">
                    <div><b>{leave.course?.name}</b><small>{leave.date_from} — {leave.date_to}</small></div>
                    <span className={`status-pill ${leave.status}`}>{statusLabel(leave.status)}</span>
                </Card>
            ))}
        </div>
    );
}
