import React, { useState } from 'react';
import { useLicenseStatus, useActivateLicense } from '@kpm/api-client';
import { Button, Input } from '@kpm/ui';
import { Key, ShieldCheck, ShieldAlert, ArrowLeft } from 'lucide-react';

interface LicenseSettingsProps {
  onBack: () => void;
}

export const LicenseSettings: React.FC<LicenseSettingsProps> = ({ onBack }) => {
  const { data: status, isLoading } = useLicenseStatus();
  const activateMutation = useActivateLicense();
  const [key, setKey] = useState('');
  const [errorMsg, setErrorMsg] = useState('');

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!key.trim()) return;

    setErrorMsg('');
    try {
      await activateMutation.mutateAsync(key);
      setKey('');
    } catch (err: any) {
      setErrorMsg(err.message || 'خطا در فعال‌سازی لایسنس.');
    }
  };

  return (
    <div className="w-full max-w-2xl mx-auto py-8 px-4 text-slate-850 dark:text-slate-100" dir="rtl">
      {/* Back Button */}
      <button
        onClick={onBack}
        className="flex items-center gap-1.5 text-xs text-slate-400 hover:text-slate-700 dark:hover:text-slate-300 mb-6"
      >
        <ArrowLeft className="w-4 h-4 transform rotate-180" />
        بازگشت به بوردها
      </button>

      <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-xl relative overflow-hidden space-y-6">
        {/* Glow */}
        <div className="absolute -top-10 -right-10 w-40 h-40 bg-brand-500/10 rounded-full blur-[50px] pointer-events-none" />

        <div className="flex items-center gap-3 border-b border-slate-100 dark:border-slate-800 pb-5">
          <Key className="w-6 h-6 text-brand-500" />
          <div>
            <h2 className="text-xl font-bold text-slate-800 dark:text-white">تنظیمات لایسنس و فعال‌سازی نسخه Pro</h2>
            <p className="text-xs text-slate-500 dark:text-slate-400">کلید لایسنس خود را جهت فعال‌سازی ویژگی‌های پیشرفته وارد کنید</p>
          </div>
        </div>

        {isLoading ? (
          <div className="py-8 text-center animate-pulse">در حال بررسی وضعیت لایسنس...</div>
        ) : (
          <div className="space-y-6">
            {/* Status Alert */}
            {status?.active ? (
              <div className="flex items-center gap-3 bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-900/50 p-4 rounded-2xl text-emerald-800 dark:text-emerald-350">
                <ShieldCheck className="w-6 h-6 text-emerald-600 dark:text-emerald-400 flex-shrink-0" />
                <div className="text-xs leading-relaxed">
                  <p className="font-bold text-sm">نسخه Pro با موفقیت فعال شده است!</p>
                  <p>کلید فعال: <code className="font-mono bg-emerald-100/50 dark:bg-emerald-900/30 px-1.5 py-0.5 rounded">{status.key}</code></p>
                  <p className="mt-1">دسترسی شما به پوشه‌بندی، فیلدهای سفارشی، ردیاب زمان و بخش گزارشات پیشرفته فعال است.</p>
                </div>
              </div>
            ) : (
              <div className="flex items-center gap-3 bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-900/50 p-4 rounded-2xl text-amber-800 dark:text-amber-350">
                <ShieldAlert className="w-6 h-6 text-amber-600 dark:text-amber-400 flex-shrink-0" />
                <div className="text-xs leading-relaxed">
                  <p className="font-bold text-sm">شما در حال حاضر از نسخه رایگان استفاده می‌کنید</p>
                  <p>جهت دسترسی به قابلیت‌های ویژه (Folders, Custom Fields, Time Tracking, Reports) باید لایسنس Pro تهیه کنید.</p>
                  <p className="mt-1 font-semibold text-brand-600">نکته برای تست: هر کلیدی که با <code className="font-mono bg-amber-100/50 dark:bg-amber-900/30 px-1.5 py-0.5 rounded">KPM-PRO-</code> شروع شود، پذیرفته خواهد شد (مثال: KPM-PRO-TESTKEY).</p>
                </div>
              </div>
            )}

            {/* Form */}
            {!status?.active && (
              <form onSubmit={handleSubmit} className="space-y-4">
                <Input
                  label="کلید لایسنس (License Key)"
                  placeholder="KPM-PRO-xxxxxx"
                  value={key}
                  onChange={(e) => setKey(e.target.value)}
                  required
                />

                {errorMsg && (
                  <p className="text-xs font-semibold text-red-650">{errorMsg}</p>
                )}

                <Button
                  type="submit"
                  className="w-full flex justify-center py-2.5"
                  isLoading={activateMutation.isLoading}
                >
                  فعال‌سازی لایسنس نسخه Pro
                </Button>
              </form>
            )}
          </div>
        )}
      </div>
    </div>
  );
};
