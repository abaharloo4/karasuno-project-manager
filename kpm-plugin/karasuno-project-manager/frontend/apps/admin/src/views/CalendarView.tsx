import React, { useState } from 'react';
import { Stage, Task } from '@kpm/api-client';
import { ChevronLeft, ChevronRight, Calendar as CalendarIcon } from 'lucide-react';
import { formatShamsiDate } from '@kpm/ui';

interface CalendarViewProps {
  stages: Stage[];
  onTaskClick: (task: Task) => void;
}

export const CalendarView: React.FC<CalendarViewProps> = ({ stages, onTaskClick }) => {
  const [currentDate, setCurrentDate] = useState(new Date());

  const year = currentDate.getFullYear();
  const month = currentDate.getMonth();

  const firstDayIndex = new Date(year, month, 1).getDay();
  const totalDays = new Date(year, month + 1, 0).getDate();

  const daysArray = Array.from({ length: totalDays }, (_, i) => i + 1);
  const prefixEmptyDays = Array.from({ length: firstDayIndex }, () => null);

  const gridDays = [...prefixEmptyDays, ...daysArray];

  const safeStages = Array.isArray(stages) ? stages : [];
  const allTasks = safeStages.flatMap(s => (Array.isArray(s.tasks) ? s.tasks : []).map(t => ({ ...t, stageColor: s.color })));

  const getTasksForDay = (day: number) => {
    return allTasks.filter(task => {
      if (!task.due_at) return false;
      const taskDate = new Date(task.due_at);
      return taskDate.getDate() === day && taskDate.getMonth() === month && taskDate.getFullYear() === year;
    });
  };

  const nextMonth = () => {
    setCurrentDate(new Date(year, month + 1, 1));
  };

  const prevMonth = () => {
    setCurrentDate(new Date(year, month - 1, 1));
  };

  const getPriorityBadge = (p: string) => {
    switch (p) {
      case 'high': return 'bg-red-550';
      case 'medium': return 'bg-amber-500';
      default: return 'bg-slate-400';
    }
  };

  return (
    <div className="w-full space-y-6 text-slate-850 dark:text-slate-100" dir="rtl">
      {/* Navigation Header */}
      <div className="flex items-center justify-between bg-slate-50 dark:bg-slate-950/40 p-4 rounded-2xl border border-slate-100 dark:border-slate-850">
        <div className="flex items-center gap-2">
          <CalendarIcon className="w-5 h-5 text-brand-500" />
          <h3 className="text-lg font-bold text-slate-800 dark:text-white">
            {formatShamsiDate(currentDate)}
          </h3>
        </div>

        <div className="flex gap-2">
          <button
            onClick={prevMonth}
            className="p-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:bg-slate-50 transition-colors"
          >
            <ChevronRight className="w-4 h-4" />
          </button>
          <button
            onClick={nextMonth}
            className="p-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:bg-slate-50 transition-colors"
          >
            <ChevronLeft className="w-4 h-4" />
          </button>
        </div>
      </div>

      {/* Grid */}
      <div className="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl overflow-hidden shadow-sm">
        {/* Days of week */}
        <div className="grid grid-cols-7 text-center font-bold text-xs text-slate-400 bg-slate-50 dark:bg-slate-950/20 py-3 border-b border-slate-100 dark:border-slate-800">
          <div>یکشنبه</div>
          <div>دوشنبه</div>
          <div>سه‌شنبه</div>
          <div>چهارشنبه</div>
          <div>پنجشنبه</div>
          <div>جمعه</div>
          <div>شنبه</div>
        </div>

        {/* Days grid */}
        <div className="grid grid-cols-7 border-collapse divide-x divide-y divide-slate-100 dark:divide-slate-800">
          {gridDays.map((day, idx) => {
            if (day === null) {
              return <div key={`empty-${idx}`} className="h-28 bg-slate-50/30 dark:bg-slate-950/5" />;
            }

            const dayTasks = getTasksForDay(day);

            return (
              <div key={day} className="h-28 p-2 flex flex-col justify-between hover:bg-slate-50/30 dark:hover:bg-slate-800/10 transition-colors relative group border-t border-r border-slate-100 dark:border-slate-850">
                <span className="text-xs font-bold text-slate-400 self-end">
                  {day}
                </span>

                <div className="flex-1 overflow-y-auto space-y-1.5 mt-1.5 scrollbar-thin">
                  {dayTasks.map(task => (
                    <div
                      key={task.id}
                      onClick={() => onTaskClick(task)}
                      className="text-[10px] font-semibold text-slate-700 dark:text-slate-200 p-1 rounded bg-slate-100 dark:bg-slate-800 border-r-2 border-brand-500 truncate cursor-pointer hover:bg-brand-50 dark:hover:bg-brand-950/20 transition-all flex items-center gap-1"
                    >
                      <span className={`w-1.5 h-1.5 rounded-full ${getPriorityBadge(task.priority)}`} />
                      <span className="truncate">{task.title}</span>
                    </div>
                  ))}
                </div>
              </div>
            );
          })}
        </div>
      </div>
    </div>
  );
};
