import React, { useState } from 'react';
import { Stage, Task } from '@kpm/api-client';
import { Badge, Avatar, formatShamsiDate } from '@kpm/ui';
import { Search, AlertCircle, CheckCircle, Clock } from 'lucide-react';

interface TableViewProps {
  stages: Stage[];
  boardMembers: any[] | undefined;
  onTaskClick: (task: Task) => void;
}

export const TableView: React.FC<TableViewProps> = ({
  stages,
  boardMembers,
  onTaskClick
}) => {
  const [search, setSearch] = useState('');
  const [priorityFilter, setPriorityFilter] = useState<string>('all');
  const [statusFilter, setStatusFilter] = useState<string>('all');

  const safeStages = Array.isArray(stages) ? stages : [];
  const allTasks = safeStages.flatMap(s => (Array.isArray(s.tasks) ? s.tasks : []).map(t => ({ ...t, stageTitle: s.title, stageColor: s.color })));


  const filteredTasks = allTasks.filter(task => {
    const matchesSearch = task.title.toLowerCase().includes(search.toLowerCase()) || 
                          (task.description && task.description.toLowerCase().includes(search.toLowerCase()));
    const matchesPriority = priorityFilter === 'all' || task.priority === priorityFilter;
    const matchesStatus = statusFilter === 'all' || task.status === statusFilter;
    return matchesSearch && matchesPriority && matchesStatus;
  });

  const getPriorityBadge = (p: string) => {
    switch (p) {
      case 'high': return <Badge variant="danger">مهم</Badge>;
      case 'medium': return <Badge variant="warning">متوسط</Badge>;
      default: return <Badge variant="gray">کم</Badge>;
    }
  };

  return (
    <div className="w-full space-y-6 text-slate-800 dark:text-slate-100" dir="rtl">
      {/* Filters Bar */}
      <div className="flex flex-col md:flex-row gap-4 justify-between items-center bg-slate-50 dark:bg-slate-950/40 p-4 rounded-2xl border border-slate-100 dark:border-slate-850">
        <div className="relative w-full md:w-80">
          <Search className="absolute right-3 top-2.5 w-4 h-4 text-slate-400" />
          <input
            type="text"
            placeholder="جستجوی تسک‌ها..."
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            className="w-full pr-9 pl-4 py-2 text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500"
          />
        </div>

        <div className="flex gap-3 w-full md:w-auto">
          {/* Priority filter */}
          <select
            value={priorityFilter}
            onChange={(e) => setPriorityFilter(e.target.value)}
            className="text-xs bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2 focus:ring-brand-500 focus:border-brand-500"
          >
            <option value="all">همه اولویت‌ها</option>
            <option value="high">مهم</option>
            <option value="medium">متوسط</option>
            <option value="low">کم</option>
          </select>

          {/* Status filter */}
          <select
            value={statusFilter}
            onChange={(e) => setStatusFilter(e.target.value)}
            className="text-xs bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2 focus:ring-brand-500 focus:border-brand-500"
          >
            <option value="all">همه وضعیت‌ها</option>
            <option value="open">در جریان</option>
            <option value="closed">کامل شده</option>
          </select>
        </div>
      </div>

      {/* Table */}
      <div className="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl overflow-hidden shadow-sm">
        <div className="overflow-x-auto">
          <table className="w-full text-right border-collapse">
            <thead>
              <tr className="bg-slate-50 dark:bg-slate-950/20 text-xs font-bold text-slate-400 uppercase border-b border-slate-100 dark:border-slate-800">
                <th className="p-4">عنوان تسک</th>
                <th className="p-4">ستون</th>
                <th className="p-4">اولویت</th>
                <th className="p-4">وضعیت</th>
                <th className="p-4">مسئولین</th>
                <th className="p-4">تاریخ تحویل</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
              {filteredTasks.length > 0 ? (
                filteredTasks.map(task => {
                  const taskAssignees = boardMembers?.filter(m => task.assignee_ids?.includes(m.id)) || [];
                  return (
                    <tr
                      key={task.id}
                      onClick={() => onTaskClick(task)}
                      className="hover:bg-slate-50/50 dark:hover:bg-slate-800/20 cursor-pointer transition-colors"
                    >
                      <td className="p-4 font-semibold text-slate-900 dark:text-white">
                        {task.title}
                      </td>
                      <td className="p-4">
                        <div className="flex items-center gap-1.5 text-xs">
                          <span className="w-2.5 h-2.5 rounded-full" style={{ backgroundColor: task.stageColor }} />
                          {task.stageTitle}
                        </div>
                      </td>
                      <td className="p-4">
                        {getPriorityBadge(task.priority)}
                      </td>
                      <td className="p-4">
                        {task.status === 'open' ? (
                          <span className="flex items-center gap-1 text-xs text-amber-600 dark:text-amber-400">
                            <Clock className="w-3.5 h-3.5" />
                            در جریان
                          </span>
                        ) : (
                          <span className="flex items-center gap-1 text-xs text-emerald-600 dark:text-emerald-400">
                            <CheckCircle className="w-3.5 h-3.5" />
                            کامل شده
                          </span>
                        )}
                      </td>
                      <td className="p-4">
                        <div className="flex -space-x-1 items-center">
                          {taskAssignees.map(a => (
                            <Avatar key={a.id} src={a.avatar} name={a.displayName} size="xs" className="border" />
                          ))}
                          {taskAssignees.length === 0 && <span className="text-xs text-slate-400">-</span>}
                        </div>
                      </td>
                      <td className="p-4 text-xs text-slate-400">
                        {task.due_at ? formatShamsiDate(task.due_at) : '-'}
                      </td>
                    </tr>
                  );
                })
              ) : (
                <tr>
                  <td colSpan={6} className="text-center py-12 text-slate-400">
                    <AlertCircle className="w-8 h-8 text-slate-300 mx-auto mb-2" />
                    تسکی پیدا نشد
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
};
