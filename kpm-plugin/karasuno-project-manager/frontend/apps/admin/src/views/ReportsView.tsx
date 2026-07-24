import React from 'react';
import { Stage } from '@kpm/api-client';
import { BarChart3, Clock, CheckCircle2, ArrowLeft } from 'lucide-react';

interface ReportsViewProps {
  stages: Stage[];
  onBack: () => void;
}

export const ReportsView: React.FC<ReportsViewProps> = ({ stages, onBack }) => {
  const safeStages = Array.isArray(stages) ? stages : [];
  const allTasks = safeStages.flatMap(s => (Array.isArray(s.tasks) ? s.tasks : []));
  const totalTasks = allTasks.length;
  const completedTasks = allTasks.filter(t => t.status === 'closed').length;
  const openTasks = totalTasks - completedTasks;

  const completionRate = totalTasks > 0 ? Math.round((completedTasks / totalTasks) * 100) : 0;

  const stageStats = safeStages.map(s => {
    const count = Array.isArray(s.tasks) ? s.tasks.length : 0;
    const percent = totalTasks > 0 ? Math.round((count / totalTasks) * 100) : 0;
    return { title: s.title, count, percent, color: s.color };
  });


  return (
    <div className="w-full space-y-6 text-slate-850 dark:text-slate-100" dir="rtl">
      {/* Top Header */}
      <div className="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-5 mb-6">
        <div className="flex items-center gap-4">
          <button
            onClick={onBack}
            className="text-slate-400 hover:text-slate-700 dark:hover:text-slate-350 p-2 rounded-lg hover:bg-slate-50 transition-colors text-sm font-semibold flex items-center gap-1"
          >
            <ArrowLeft className="w-4 h-4 transform rotate-180" />
            بازگشت به بورد
          </button>
          <div>
            <h2 className="text-xl font-bold text-slate-800 dark:text-white">گزارشات و تحلیل پروژه (Reports)</h2>
            <p className="text-xs text-slate-500 dark:text-slate-400">وضعیت پیشرفت کارها و بررسی بار کاری تیم</p>
          </div>
        </div>
      </div>

      {/* Grid Stats */}
      <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
        {/* Total Progress */}
        <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl flex items-center gap-4 shadow-sm relative overflow-hidden">
          <div className="p-3 bg-brand-500/10 rounded-2xl text-brand-500">
            <BarChart3 className="w-6 h-6" />
          </div>
          <div>
            <span className="text-xs text-slate-450 dark:text-slate-550 block mb-0.5">نرخ تکمیل کل پروژه</span>
            <span className="text-2xl font-black text-slate-800 dark:text-white">{completionRate}%</span>
          </div>
          <div className="absolute bottom-0 right-0 left-0 h-1.5 bg-slate-100 dark:bg-slate-800">
            <div className="h-full bg-brand-500 transition-all duration-500" style={{ width: `${completionRate}%` }} />
          </div>
        </div>

        {/* Closed Tasks */}
        <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl flex items-center gap-4 shadow-sm">
          <div className="p-3 bg-emerald-500/10 rounded-2xl text-emerald-500">
            <CheckCircle2 className="w-6 h-6" />
          </div>
          <div>
            <span className="text-xs text-slate-450 dark:text-slate-550 block mb-0.5">کارهای انجام شده</span>
            <span className="text-2xl font-black text-slate-800 dark:text-white">{completedTasks} <span className="text-xs text-slate-400 font-normal">از {totalTasks}</span></span>
          </div>
        </div>

        {/* Open Tasks */}
        <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-2xl flex items-center gap-4 shadow-sm">
          <div className="p-3 bg-amber-500/10 rounded-2xl text-amber-500">
            <Clock className="w-6 h-6" />
          </div>
          <div>
            <span className="text-xs text-slate-450 dark:text-slate-550 block mb-0.5">کارهای باز و در جریان</span>
            <span className="text-2xl font-black text-slate-800 dark:text-white">{openTasks} <span className="text-xs text-slate-400 font-normal">تسک</span></span>
          </div>
        </div>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4">
        {/* Stage distribution chart */}
        <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-3xl space-y-4 shadow-sm">
          <h4 className="text-sm font-bold text-slate-700 dark:text-slate-350">توزیع کارهای بورد در ستون‌ها</h4>
          <div className="space-y-4 pt-2">
            {stageStats.map(stat => (
              <div key={stat.title} className="space-y-1.5">
                <div className="flex items-center justify-between text-xs font-semibold">
                  <span className="text-slate-700 dark:text-slate-300 flex items-center gap-1.5">
                    <span className="w-2.5 h-2.5 rounded-full" style={{ backgroundColor: stat.color }} />
                    {stat.title}
                  </span>
                  <span className="text-slate-505">{stat.count} کار ({stat.percent}%)</span>
                </div>
                <div className="h-2 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                  <div
                    className="h-full rounded-full transition-all duration-500"
                    style={{ backgroundColor: stat.color, width: `${stat.percent}%` }}
                  />
                </div>
              </div>
            ))}
            {stageStats.length === 0 && (
              <p className="text-xs text-slate-400 text-center py-8">ستونی وجود ندارد.</p>
            )}
          </div>
        </div>

        {/* circular progress gauge */}
        <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-3xl flex flex-col items-center justify-center space-y-4 shadow-sm">
          <h4 className="text-sm font-bold text-slate-700 dark:text-slate-350 self-start">وضعیت سلامت پروژه</h4>
          <div className="relative w-40 h-40 flex items-center justify-center">
            <svg className="w-full h-full transform -rotate-90">
              <circle
                cx="80"
                cy="80"
                r="64"
                className="stroke-slate-100 dark:stroke-slate-800 fill-none"
                strokeWidth="10"
              />
              <circle
                cx="80"
                cy="80"
                r="64"
                className="stroke-brand-500 fill-none transition-all duration-500"
                strokeWidth="10"
                strokeDasharray={402}
                strokeDashoffset={402 - (402 * completionRate) / 100}
                strokeLinecap="round"
              />
            </svg>
            <div className="absolute text-center">
              <span className="text-3xl font-black text-slate-800 dark:text-white">{completionRate}%</span>
              <span className="text-[10px] text-slate-400 block mt-0.5">نرخ تکمیل</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};
