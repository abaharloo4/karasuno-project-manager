import React from 'react';
import ReactDOM from 'react-dom/client';
import App from './App';
import './index.css';

const container = document.getElementById('karasuno-portal-root');

if (container) {
  const view = container.getAttribute('data-view') || 'dashboard';
  const boardIdStr = container.getAttribute('data-board-id');
  const boardId = boardIdStr ? parseInt(boardIdStr, 10) : null;

  const root = ReactDOM.createRoot(container);
  root.render(
    <React.StrictMode>
      <App view={view} boardId={boardId} />
    </React.StrictMode>
  );
}
