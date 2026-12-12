import React, { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import Framework7 from 'framework7/lite/bundle';
import Framework7React from 'framework7-react';
import 'framework7/css/bundle';
import './student.css';
import App from './App.jsx';

Framework7.use(Framework7React);

createRoot(document.getElementById('student-app')).render(<App />);

if ('serviceWorker' in navigator && import.meta.env.PROD) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/service-worker.js'));
}
