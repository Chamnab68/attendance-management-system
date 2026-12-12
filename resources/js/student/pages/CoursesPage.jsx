import React, { useEffect, useState } from 'react';
import { Block, Card, Progressbar } from 'framework7-react';
import api from '../api';

export default function CoursesPage() {
    const [courses, setCourses] = useState([]);
    const [selected, setSelected] = useState(null);
    const [records, setRecords] = useState([]);

    useEffect(() => {
        api.get('/student/courses').then(({ data }) => setCourses(data.courses)).catch(() => {});
    }, []);

    const openCourse = async (course) => {
        setSelected(course);
        const { data } = await api.get('/student/history', { params: { course_id: course.id } });
        setRecords(data.records);
    };

    const label = { present: 'វត្តមាន', late: 'យឺត', permission: 'ច្បាប់', absent: 'អវត្តមាន' };
    return (
        <div className="phone-shell">
            <div className="app-header"><h1>{selected ? selected.name : 'មុខវិជ្ជា និងប្រវត្តិ'}</h1></div>
            {!selected ? courses.map((course) => (
                <Card key={course.id} className="course-card" onClick={() => openCourse(course)}>
                    <div className="course-row"><b>{course.name}</b><b>{course.rate ?? '-'}%</b></div>
                    <Progressbar progress={course.rate || 0} color={course.rate !== null && course.rate < 80 ? 'red' : 'green'} />
                </Card>
            )) : (
                <>
                    <Block><a href="#" onClick={(e) => { e.preventDefault(); setSelected(null); }}>‹ ត្រឡប់មុខវិជ្ជា</a></Block>
                    {records.map((record) => (
                        <Card key={record.id} className="history-row">
                            <div><b>{record.session?.title}</b><small>{record.checked_at}</small></div>
                            <span className={`status-pill ${record.status}`}>{label[record.status] || record.status}</span>
                        </Card>
                    ))}
                </>
            )}
        </div>
    );
}
