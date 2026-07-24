import React, { useState } from 'react';
import { useMyTasks, Task } from '@kpm/api-client';
import { Badge, formatShamsiDate } from '@kpm/ui';
import { TaskDrawer } from '../components/TaskDrawer';
import { Calendar, CheckCircle, Clock } from 'lucide-react';

interface MyTasksProps {
  onBack: () => void;
  activeTab?: 'assigned' | 'today' | 'overdue';
  setActiveTab?: (tab: 'assigned' | 'today' | 'overdue') => void;
}

export const MyTasks: React.FC<MyTasksProps> = ({ onBack, activeTab: externalActiveTab, setActiveTab: externalSetActiveTab }) => {
  const { data: tasks, isLoading } = useMyTasks();
  const [internalActiveTab, setInternalActiveTab] = useState<'assigned' | 'today' | 'overdue'>('assigned');
  const activeTab = externalActiveTab || internalActiveTab;
  const setActiveTab = externalSetActiveTab || setInternalActiveTab;
  const [selectedTask, setSelectedTask] = useState<Task | null>(null);
  const [isDrawerOpen, setIsDrawerOpen] = useState(false);

  const getFilteredTasks = () => {
    if (!Array.isArray(tasks)) return [];

    const now = new Date();
    now.setHours(0, 0, 0, 0);

    return tasks.filter(task => {
      if (!task.due_at) {
        return activeTab === 'assigned';
      }

      const due = new Date(task.due_at);
      due.setHours(0, 0, 0, 0);

      if (activeTab === 'today') {
        return due.getTime() === now.getTime() && task.status === 'open';
      }

      if (activeTab === 'overdue') {
        return due.getTime() < now.getTime() && task.status === 'open';
      }

      return true;
    });
  };

  const getPriorityBadge = (p: string) => {
    switch (p) {
      case 'high': return <Badge variant="danger">مهم</Badge>;
      case 'medium': return <Badge variant="warning">متوسط</Badge>;
      default: return <Badge variant="gray">کم</Badge>;
    }
  };

  const filtered = getFilteredTasks();

  return (
    <div className="w-full space-y-6 text-slate-850 dark:text-slate-100" dir="rtl">
      {/* Top Header */}
      <div className="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-5 mb-6">
        <div className="flex items-center gap-4">
          <button
            onClick={onBack}
            className="text-slate-400 hover:text-slate-700 dark:hover:text-slate-350 p-2 rounded-lg hover:bg-slate-50 transition-colors text-sm font-semibold"
          >
            بازگشت به بوردها
          </button>
          <div>
            <h2 className="text-xl font-bold text-slate-800 dark:text-white">کارهای من (My Tasks)</h2>
            <p className="text-xs text-slate-500 dark:text-slate-400">لیست تمامی تسک‌هایی که به شما واگذار شده است</p>
          </div>
        </div>
      </div>

      {/* Tabs */}
      <div className="flex gap-2 border-b border-slate-100 dark:border-slate-800 pb-px">
        {(['assigned', 'today', 'overdue'] as const).map(tab => (
          <button
            key={tab}
            onClick={() => setActiveTab(tab)}
            className={`pb-3 px-4 text-sm font-semibold border-b-2 transition-colors ${
              activeTab === tab
                ? 'border-brand-500 text-brand-500'
                : 'border-transparent text-slate-450 hover:text-slate-700'
            }`}
          >
            {tab === 'assigned' && 'همه کارهای واگذار شده'}
            {tab === 'today' && 'کارهای امروز'}
            {tab === 'overdue' && 'کارهای به تعویق افتاده'}
          </button>
        ))}
      </div>

      {/* List */}
      <div className="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl overflow-hidden shadow-sm">
        {isLoading ? (
          <div className="p-8 text-center animate-pulse">در حال بارگذاری تسک‌ها...</div>
        ) : filtered.length > 0 ? (
          <div className="divide-y divide-slate-100 dark:divide-slate-800">
            {filtered.map(task => (
              <div
                key={task.id}
                onClick={() => {
                  setSelectedTask(task);
                  setIsDrawerOpen(true);
                }}
                className="p-4 flex items-center justify-between hover:bg-slate-50/50 dark:hover:bg-slate-800/10 cursor-pointer transition-colors"
              >
                <div>
                  <h4 className="font-semibold text-slate-900 dark:text-white mb-1">{task.title}</h4>
                  <div className="flex items-center gap-2 text-xs text-slate-400">
                    <span>بورد #{task.board_id}</span>
                    <span>•</span>
                    {getPriorityBadge(task.priority)}
                  </div>
                </div>

                <div className="flex items-center gap-4">
                  {task.due_at && (
                    <span className="text-xs text-slate-400 flex items-center gap-1">
                      <Calendar className="w-3.5 h-3.5" />
                      {formatShamsiDate(task.due_at)}
                    </span>
                  )}
                  {task.status === 'open' ? (
                    <span className="flex items-center gap-1 text-xs text-amber-605">
                      <Clock className="w-3.5 h-3.5" />
                      در جریان
                    </span>
                  ) : (
                    <span className="flex items-center gap-1 text-xs text-emerald-600">
                      <CheckCircle className="w-3.5 h-3.5" />
                      کامل شده
                    </span>
                  )}
                </div>
              </div>
            ))}
          </div>
        ) : (
          <div className="p-12 text-center text-slate-400">
            <CheckCircle className="w-10 h-10 text-slate-200 mx-auto mb-2" />
            تسکی در این بخش وجود ندارد.
          </div>
        )}
      </div>

      {selectedTask && (
        <TaskDrawer
          isOpen={isDrawerOpen}
          onClose={() => setIsDrawerOpen(false)}
          task={selectedTask}
          boardId={selectedTask.board_id}
        />
      )}
    </div>
  );
};
