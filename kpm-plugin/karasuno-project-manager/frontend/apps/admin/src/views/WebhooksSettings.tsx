import React, { useState } from 'react';
import { useWebhooks, useCreateWebhook, useDeleteWebhook } from '@kpm/api-client';
import { Button, Input } from '@kpm/ui';
import { Link2, Trash2, ArrowLeft, ShieldAlert } from 'lucide-react';

interface WebhooksSettingsProps {
  boardId: number;
  onBack: () => void;
}

export const WebhooksSettings: React.FC<WebhooksSettingsProps> = ({ boardId, onBack }) => {
  const { data: webhooks, isLoading } = useWebhooks(boardId);
  const createMutation = useCreateWebhook(boardId);
  const deleteMutation = useDeleteWebhook(boardId);

  const [name, setName] = useState('');
  const [url, setUrl] = useState('');
  const [events, setEvents] = useState<string[]>(['task_created', 'task_moved']);

  const handleCreate = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!name.trim() || !url.trim()) return;

    try {
      await createMutation.mutateAsync({
        name,
        url,
        events: events.join(','),
      });
      setName('');
      setUrl('');
      setEvents(['task_created', 'task_moved']);
    } catch (err) {
      console.error(err);
    }
  };

  const handleDelete = async (id: number) => {
    if (window.confirm('آیا از حذف این وب‌هوک اطمینان دارید؟')) {
      try {
        await deleteMutation.mutateAsync(id);
      } catch (err) {
        console.error(err);
      }
    }
  };

  const toggleEvent = (evt: string) => {
    setEvents((prev) =>
      prev.includes(evt) ? prev.filter((e) => e !== evt) : [...prev, evt]
    );
  };

  return (
    <div className="w-full space-y-6 text-slate-850 dark:text-slate-100" dir="rtl">
      {/* Header */}
      <div className="flex items-center gap-4 border-b border-slate-100 dark:border-slate-800 pb-5 mb-6">
        <button
          onClick={onBack}
          className="text-slate-400 hover:text-slate-700 dark:hover:text-slate-350 p-2 rounded-lg hover:bg-slate-50 transition-colors text-sm font-semibold flex items-center gap-1"
        >
          <ArrowLeft className="w-4 h-4 transform rotate-180" />
          بازگشت به بورد
        </button>
        <div>
          <h2 className="text-xl font-bold text-slate-800 dark:text-white flex items-center gap-2">
            <Link2 className="w-5 h-5 text-brand-500" />
            تنظیمات وب‌هوک خروجی (Outgoing Webhooks)
          </h2>
          <p className="text-xs text-slate-500 dark:text-slate-400">ارسال خودکار تغییرات بورد به سرویس‌های خارجی (مانند Slack, Zapier, Webhook.site)</p>
        </div>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
        {/* Create Webhook Form */}
        <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm space-y-4">
          <h3 className="text-sm font-bold text-slate-700 dark:text-slate-300">ثبت وب‌هوک جدید</h3>

          <form onSubmit={handleCreate} className="space-y-4">
            <Input
              label="نام وب‌هوک"
              placeholder="مثال: بات اسلک"
              value={name}
              onChange={(e) => setName(e.target.value)}
              required
            />

            <Input
              label="آدرس وب‌هوک (Payload URL)"
              placeholder="https://yourserver.com/webhook"
              value={url}
              onChange={(e) => setUrl(e.target.value)}
              required
            />

            <div>
              <label className="block text-xs font-semibold text-slate-700 dark:text-slate-350 mb-2">
                رویدادهای مشترک (Events)
              </label>
              <div className="space-y-2">
                {[
                  { value: 'task_created', label: 'ایجاد تسک جدید' },
                  { value: 'task_moved', label: 'انتقال و تغییر ستون تسک' },
                  { value: 'task_deleted', label: 'حذف تسک' },
                ].map((item) => (
                  <label key={item.value} className="flex items-center gap-2 text-xs cursor-pointer">
                    <input
                      type="checkbox"
                      checked={events.includes(item.value)}
                      onChange={() => toggleEvent(item.value)}
                      className="rounded text-brand-500 border-slate-300 focus:ring-brand-500"
                    />
                    <span>{item.label}</span>
                  </label>
                ))}
              </div>
            </div>

            <Button
              type="submit"
              className="w-full flex justify-center mt-6"
              isLoading={createMutation.isLoading}
            >
              ایجاد وب‌هوک
            </Button>
          </form>
        </div>

        {/* Webhooks List */}
        <div className="lg:col-span-2 space-y-4">
          <div className="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-900/50 p-4 rounded-2xl flex items-start gap-3 text-xs leading-relaxed text-amber-800 dark:text-amber-350 mb-4">
            <ShieldAlert className="w-5 h-5 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5" />
            <div>
              <p className="font-bold">تاییدیه امنیتی امضای هدر (HMAC SHA-256)</p>
              <p>هر درخواست وب‌هوک ارسال شده دارای هدر <code className="font-mono bg-amber-100/50 dark:bg-amber-900/30 px-1 py-0.5 rounded">X-KPM-Signature</code> است که با استفاده از الگوریتم HMAC SHA-256 و کلید خصوصیِ وب‌هوک (Secret) رمزنگاری شده است تا از صحت منشا درخواست اطمینان حاصل کنید.</p>
            </div>
          </div>

          <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm">
            <h3 className="text-sm font-bold text-slate-750 dark:text-slate-300 mb-4">وب‌هوک‌های ثبت شده</h3>

            {isLoading ? (
              <p className="text-xs text-slate-400 py-6 text-center animate-pulse">در حال دریافت لیست وب‌هوک‌ها...</p>
            ) : webhooks && webhooks.length > 0 ? (
              <div className="divide-y divide-slate-100 dark:divide-slate-800">
                {webhooks.map((hook: any) => (
                  <div key={hook.id} className="py-4 first:pt-0 last:pb-0 flex items-start justify-between gap-4">
                    <div className="space-y-1.5 flex-1 min-w-0">
                      <div className="flex items-center gap-2">
                        <span className="font-bold text-xs text-slate-800 dark:text-white">{hook.name}</span>
                        <span className="text-[10px] bg-slate-100 dark:bg-slate-800 text-slate-500 px-1.5 py-0.5 rounded-full">
                          فعال
                        </span>
                      </div>
                      <p className="text-xs text-slate-500 font-mono truncate">{hook.url}</p>
                      <div className="text-[10px] text-slate-400 space-y-1">
                        <p>رویدادها: <span className="font-semibold text-slate-600 dark:text-slate-300">{hook.events}</span></p>
                        <p>کلید سکرت: <code className="font-mono bg-slate-50 dark:bg-slate-950/50 px-1 py-0.5 rounded text-brand-600 select-all">{hook.secret}</code></p>
                      </div>
                    </div>

                    <button
                      onClick={() => handleDelete(hook.id)}
                      className="p-2 text-slate-400 hover:text-red-650 hover:bg-red-50 dark:hover:bg-red-950/30 rounded-xl transition-colors"
                      title="حذف وب‌هوک"
                    >
                      <Trash2 className="w-4 h-4" />
                    </button>
                  </div>
                ))}
              </div>
            ) : (
              <p className="text-xs text-slate-400 py-8 text-center">هیچ وب‌هوکی برای این بورد ثبت نشده است.</p>
            )}
          </div>
        </div>
      </div>
    </div>
  );
};
