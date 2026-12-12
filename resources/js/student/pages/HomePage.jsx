import React, { useEffect, useState } from 'react';
import { Block, BlockTitle, Card, Button, Progressbar } from 'framework7-react';
import api from '../api';

export default function HomePage({ navigate }) {
    const [data, setData] = useState({ courses: [], open: [], recent: [] });
    const [error, setError] = useState('');

    useEffect(() => {
        api.get('/student/home').then(({ data }) => setData(data)).catch((e) => setError(e.response?.data?.message || 'មិនអាចទាញទិន្នន័យបាន'));
    }, []);

    return (
        <div className="phone-shell">
            <div className="app-header">
                <div>
                    <small>សួស្តី 👋</small>
                    <h1>{JSON.parse(localStorage.getItem('student_user') || '{}').name || 'និស្សិត'}</h1>
                </div>
                {(() => {
                    const currentUser = JSON.parse(localStorage.getItem('student_user') || '{}');
                    return currentUser.profile_photo_url
                        ? <img className="header-avatar header-avatar-photo" src={currentUser.profile_photo_url} alt={currentUser.name} />
                        : <div className="header-avatar">{(currentUser.name || 'N').charAt(0)}</div>;
                })()}
            </div>
            {error && <Card className="error-card">{error}</Card>}
            {data.open.map((session) => (
                <Card key={session.id} className="open-card">
                    <div className="open-label">● កំពុងបើកកត់វត្តមាន</div>
                    <h2>{session.course?.name}</h2>
                    <p>{session.course?.code} · {session.title}</p>
                    <Button fill className="gold-button" onClick={() => navigate('scan')}>កត់វត្តមានឥឡូវនេះ</Button>
                </Card>
            ))}
            <BlockTitle>អត្រាវត្តមាន</BlockTitle>
            {data.courses.map((course) => (
                <Card key={course.id} className="course-card">
                    <div className="course-row"><b>{course.name}</b><b className={course.rate !== null && course.rate < 80 ? 'danger' : ''}>{course.rate ?? '-'}%</b></div>
                    <Progressbar progress={course.rate || 0} color={course.rate !== null && course.rate < 80 ? 'red' : 'green'} />
                </Card>
            ))}
            <BlockTitle>ប្រវត្តិថ្មីៗ</BlockTitle>
            {data.recent.map((record) => (
                <Card key={record.id} className="history-row">
                    <b>{record.session?.course?.name || 'មុខវិជ្ជា'}</b>
                    <span className={`status-pill ${record.status}`}>{record.status === 'present' ? 'វត្តមាន' : record.status === 'late' ? 'យឺត' : record.status === 'permission' ? 'ច្បាប់' : 'អវត្តមាន'}</span>
                </Card>
            ))}
        </div>
    );
}
