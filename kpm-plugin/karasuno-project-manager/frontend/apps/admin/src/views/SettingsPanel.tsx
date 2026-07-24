import React, { useState } from 'react';
import {
  useSettings,
  useUpdateSettings,
  useTestSmtp,
  useTestStorage,
  useApiKeys,
  useCreateApiKey,
  useDeleteApiKey,
  useBoards,
  usePortalUsers,
  useUpdatePortalUsers
} from '@kpm/api-client';
import { Button, Input } from '@kpm/ui';
import {
  Settings,
  Key,
  Mail,
  Cloud,

  ArrowLeft,
  Save,
  Send,
  RefreshCw,
  CheckCircle,
  AlertCircle,
  Users,
  Webhook,
  Trash2,
  Copy,
  FolderOpen
} from 'lucide-react';
import { WebhooksSettings } from './WebhooksSettings';

interface SettingsPanelProps {
  onBack: () => void;
}

type TabType = 'general' | 'frontend_guide' | 'smtp' | 'storage' | 'webhooks' | 'members';

export const SettingsPanel: React.FC<SettingsPanelProps> = ({ onBack }) => {
  const [activeTab, setActiveTab] = useState<TabType>('general');



  // Settings API
  const { data: settings, isLoading: isSettingsLoading } = useSettings();
  const updateSettings = useUpdateSettings();

  // Users Directory API


  // API Keys API
  const { data: apiKeys, isLoading: isKeysLoading } = useApiKeys();
  const createApiKeyMutation = useCreateApiKey();
  const deleteApiKeyMutation = useDeleteApiKey();
  const [newKeyName, setNewKeyName] = useState('');
  const [generatedKey, setGeneratedKey] = useState('');

  // Boards List for Webhooks routing
  const { data: boards } = useBoards();
  const [webhookBoardId, setWebhookBoardId] = useState<number | null>(null);

  // Portal Users API
  const { data: portalUsers, isLoading: isPortalUsersLoading } = usePortalUsers();
  const updatePortalUsersMutation = useUpdatePortalUsers();
  const [selectedPortalUsers, setSelectedPortalUsers] = useState<number[]>([]);
  const [userSearchQuery, setUserSearchQuery] = useState('');


  // Test Triggers
  const testSmtpMutation = useTestSmtp();
  const testStorageMutation = useTestStorage();


  // SMTP form states
  const [testEmail, setTestEmail] = useState('');
  const [smtpState, setSmtpState] = useState({
    smtp_host: '',
    smtp_port: 25,
    smtp_username: '',
    smtp_password: '',
    smtp_encryption: '',
    smtp_from_email: '',
    smtp_from_name: '',
  });

  // Storage form states
  const [storageState, setStorageState] = useState({
    storage_type: 'local',
    s3_key: '',
    s3_secret: '',
    s3_region: '',
    s3_bucket: '',
    s3_endpoint: '',
  });

  // General states
  const [generalState, setGeneralState] = useState({
    language: 'fa',
    date_format: 'Y-m-d',
    timezone: 'Asia/Tehran',
  });

  // Sync loaded states
  React.useEffect(() => {
    if (settings) {
      setSmtpState({
        smtp_host: settings.smtp_host || '',
        smtp_port: settings.smtp_port || 25,
        smtp_username: settings.smtp_username || '',
        smtp_password: settings.smtp_password || '',
        smtp_encryption: settings.smtp_encryption || '',
        smtp_from_email: settings.smtp_from_email || '',
        smtp_from_name: settings.smtp_from_name || '',
      });
      setStorageState({
        storage_type: settings.storage_type || 'local',
        s3_key: settings.s3_key || '',
        s3_secret: settings.s3_secret || '',
        s3_region: settings.s3_region || '',
        s3_bucket: settings.s3_bucket || '',
        s3_endpoint: settings.s3_endpoint || '',
      });
      setGeneralState({
        language: settings.language || 'fa',
        date_format: settings.date_format || 'Y-m-d',
        timezone: settings.timezone || 'Asia/Tehran',
      });
    }
  }, [settings]);

  // Sync portal users selection when data loads
  React.useEffect(() => {
    if (Array.isArray(portalUsers)) {
      setSelectedPortalUsers(portalUsers.filter((u: any) => u && u.allowed).map((u: any) => u.id));
    }
  }, [portalUsers]);


  const [feedbackMsg, setFeedbackMsg] = useState({ type: '', text: '' });

  const handleSaveGeneral = async (e: React.FormEvent) => {
    e.preventDefault();
    setFeedbackMsg({ type: '', text: '' });
    try {
      await updateSettings.mutateAsync(generalState);
      setFeedbackMsg({ type: 'success', text: 'تنظیمات عمومی با موفقیت ذخیره شد.' });
    } catch (err: any) {
      setFeedbackMsg({ type: 'error', text: err.message || 'خطا در ذخیره‌سازی تنظیمات عمومی.' });
    }
  };

  const handleSaveSmtp = async (e: React.FormEvent) => {
    e.preventDefault();
    setFeedbackMsg({ type: '', text: '' });
    try {
      await updateSettings.mutateAsync(smtpState);
      setFeedbackMsg({ type: 'success', text: 'تنظیمات ایمیل با موفقیت ذخیره شد.' });
    } catch (err: any) {
      setFeedbackMsg({ type: 'error', text: err.message || 'خطا در ذخیره‌سازی تنظیمات ایمیل.' });
    }
  };

  const handleSaveStorage = async (e: React.FormEvent) => {
    e.preventDefault();
    setFeedbackMsg({ type: '', text: '' });
    try {
      await updateSettings.mutateAsync(storageState);
      setFeedbackMsg({ type: 'success', text: 'تنظیمات فضای ذخیره‌سازی با موفقیت ذخیره شد.' });
    } catch (err: any) {
      setFeedbackMsg({ type: 'error', text: err.message || 'خطا در ذخیره‌سازی تنظیمات ذخیره‌سازی.' });
    }
  };

  const handleTestSmtp = async () => {
    if (!testEmail) {
      setFeedbackMsg({ type: 'error', text: 'لطفاً آدرس ایمیل تست را وارد کنید.' });
      return;
    }
    setFeedbackMsg({ type: '', text: '' });
    try {
      const res = await testSmtpMutation.mutateAsync({ to: testEmail, ...smtpState });
      if (res.success) {
        setFeedbackMsg({ type: 'success', text: 'ایمیل تست با موفقیت ارسال شد. لطفاً صندوق ورودی خود را بررسی کنید.' });
      }
    } catch (err: any) {
      setFeedbackMsg({ type: 'error', text: err.message || 'خطا در اتصال یا ارسال ایمیل تست.' });
    }
  };

  const handleTestStorage = async () => {
    setFeedbackMsg({ type: '', text: '' });
    try {
      const res = await testStorageMutation.mutateAsync(storageState);
      if (res.success) {
        setFeedbackMsg({ type: 'success', text: 'ارتباط با درایور فضای ذخیره‌سازی با موفقیت تایید شد.' });
      }
    } catch (err: any) {
      setFeedbackMsg({ type: 'error', text: err.message || 'خطا در اتصال به درایور فضای ذخیره‌سازی.' });
    }
  };

  const handleCreateKey = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!newKeyName.trim()) return;
    setGeneratedKey('');
    try {
      const res = await createApiKeyMutation.mutateAsync(newKeyName);
      if (res.success) {
        setGeneratedKey(res.key.key);
        setNewKeyName('');
      }
    } catch (err: any) {
      setFeedbackMsg({ type: 'error', text: err.message || 'خطا در تولید کلید API.' });
    }
  };

  const handleDeleteKey = async (id: string) => {
    if (!confirm('آیا از حذف این کلید دسترسی اطمینان دارید؟')) return;
    try {
      await deleteApiKeyMutation.mutateAsync(id);
    } catch (err: any) {
      alert(err.message || 'خطا در حذف کلید API.');
    }
  };

  const handleSavePortalUsers = async () => {
    setFeedbackMsg({ type: '', text: '' });
    try {
      await updatePortalUsersMutation.mutateAsync(selectedPortalUsers);
      setFeedbackMsg({ type: 'success', text: 'لیست کاربران مجاز پورتال با موفقیت ذخیره شد.' });
    } catch (err: any) {
      setFeedbackMsg({ type: 'error', text: err.message || 'خطا در ذخیره کاربران مجاز.' });
    }
  };

  const togglePortalUser = (userId: number) => {
    setSelectedPortalUsers(prev =>
      prev.includes(userId) ? prev.filter(id => id !== userId) : [...prev, userId]
    );
  };





  return (
    <div className="w-full max-w-4xl mx-auto py-6 px-4" dir="rtl">
      {/* Header & Back Action */}
      <button
        onClick={onBack}
        className="flex items-center gap-1.5 text-xs text-slate-400 hover:text-slate-700 dark:hover:text-slate-300 mb-6 transition"
      >
        <ArrowLeft className="w-4 h-4 transform rotate-180" />
        بازگشت به لیست بوردها
      </button>

      <div className="flex flex-col md:flex-row gap-6">
        {/* Navigation Sidebar */}
        <div className="w-full md:w-64 flex flex-col gap-1">
          <button
            onClick={() => { setActiveTab('general'); setFeedbackMsg({ type: '', text: '' }); }}
            className={`flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition ${activeTab === 'general' ? 'bg-brand-500 text-white shadow-md' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800'}`}
          >
            <Settings className="w-4 h-4" />
            تنظیمات عمومی
          </button>
          <button
            onClick={() => { setActiveTab('frontend_guide'); setFeedbackMsg({ type: '', text: '' }); }}
            className={`flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition ${activeTab === 'frontend_guide' ? 'bg-brand-500 text-white shadow-md' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800'}`}
          >
            <RefreshCw className="w-4 h-4" />
            راهنمای شورت‌کدها
          </button>
          <button
            onClick={() => { setActiveTab('smtp'); setFeedbackMsg({ type: '', text: '' }); }}
            className={`flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition ${activeTab === 'smtp' ? 'bg-brand-500 text-white shadow-md' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800'}`}
          >
            <Mail className="w-4 h-4" />
            تنظیمات ایمیل و SMTP
          </button>
          <button
            onClick={() => { setActiveTab('storage'); setFeedbackMsg({ type: '', text: '' }); }}
            className={`flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition ${activeTab === 'storage' ? 'bg-brand-500 text-white shadow-md' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800'}`}
          >
            <Cloud className="w-4 h-4" />
            ذخیره‌سازی ابری
          </button>
          <button
            onClick={() => { setActiveTab('webhooks'); setFeedbackMsg({ type: '', text: '' }); }}
            className={`flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition ${activeTab === 'webhooks' ? 'bg-brand-500 text-white shadow-md' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800'}`}
          >
            <Webhook className="w-4 h-4" />
            وب‌هوک و کلیدهای API
          </button>
          <button
            onClick={() => { setActiveTab('members'); setFeedbackMsg({ type: '', text: '' }); }}
            className={`flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition ${activeTab === 'members' ? 'bg-brand-500 text-white shadow-md' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800'}`}
          >
            <Users className="w-4 h-4" />
            کاربران مجاز پورتال
          </button>
        </div>

        {/* Content Panel */}
        <div className="flex-1 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-850 rounded-3xl p-6 shadow-xl relative overflow-hidden min-h-[400px]">
          {isSettingsLoading ? (
            <div className="flex items-center justify-center h-64 text-slate-400 dark:text-slate-500 animate-pulse text-sm">
              در حال بارگذاری تنظیمات...
            </div>
          ) : (
            <div className="space-y-6">
              {/* Feedback messages */}
              {feedbackMsg.text && (
                <div className={`flex items-start gap-3 p-4 rounded-xl text-xs ${feedbackMsg.type === 'success' ? 'bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-250/30 text-emerald-800 dark:text-emerald-350' : 'bg-red-50 dark:bg-red-950/20 border border-red-250/30 text-red-800 dark:text-red-350'}`}>
                  {feedbackMsg.type === 'success' ? <CheckCircle className="w-5 h-5 flex-shrink-0" /> : <AlertCircle className="w-5 h-5 flex-shrink-0" />}
                  <div>{feedbackMsg.text}</div>
                </div>
              )}

              {/* General Tab */}
              {activeTab === 'general' && (
                <form onSubmit={handleSaveGeneral} className="space-y-5">
                  <h3 className="text-lg font-bold border-b border-slate-100 dark:border-slate-800 pb-3">تنظیمات عمومی</h3>
                  <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                      <label className="block text-xs font-semibold text-slate-500 mb-1.5">زبان پیش‌فرض</label>
                      <select
                        value={generalState.language}
                        onChange={(e) => setGeneralState({ ...generalState, language: e.target.value })}
                        className="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2 text-sm text-slate-800 dark:text-slate-200"
                      >
                        <option value="fa">فارسی (Persian)</option>
                        <option value="en">English (انگلیسی)</option>
                      </select>
                    </div>

                    <div>
                      <label className="block text-xs font-semibold text-slate-500 mb-1.5">فرمت تاریخ</label>
                      <select
                        value={generalState.date_format}
                        onChange={(e) => setGeneralState({ ...generalState, date_format: e.target.value })}
                        className="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2 text-sm text-slate-800 dark:text-slate-200"
                      >
                        <option value="Y-m-d">YYYY-MM-DD (2026-07-14)</option>
                        <option value="j F Y">j F Y (۲۴ تیر ۱۴۰۵)</option>
                      </select>
                    </div>
                  </div>

                  <Button type="submit" isLoading={updateSettings.isLoading} className="flex items-center gap-2">
                    <Save className="w-4 h-4" />
                    ذخیره تغییرات عمومی
                  </Button>
                </form>
              )}

              {/* Shortcodes Guide Tab */}
              {activeTab === 'frontend_guide' && (
                <div className="space-y-6 text-slate-800 dark:text-slate-200">
                  <h3 className="text-lg font-bold border-b border-slate-100 dark:border-slate-800 pb-3">راهنمای استفاده از شورت‌کدها در صفحات سایت</h3>
                  
                  <div className="space-y-4 text-xs leading-relaxed">
                    <p>
                      افزونه Karasuno Project Manager دارای ۳ شورت‌کد اصلی برای نمایش بوردها و کارها در صفحات عمومی یا نوشته‌های وردپرس است. شما می‌توانید با کپی کردن هر یک از شورت‌کدهای زیر، آن‌ها را در ویرایشگر وردپرس قرار دهید:
                    </p>

                    <div className="space-y-3">
                      <h4 className="font-bold text-slate-700 dark:text-slate-350 flex items-center gap-1.5">
                        <FolderOpen className="w-4 h-4 text-brand-500" />
                        ۱. نمایش یک بورد خاص:
                      </h4>
                      <p>جهت رندر کردن یک بورد با تمام ویژگی‌های درگ‌اند-دراپ، تقویم و گزارشات، شورت‌کد زیر را با شناسه (ID) بورد مد نظر وارد کنید:</p>
                      <pre className="bg-slate-950 text-emerald-400 p-3 rounded-xl font-mono text-xs select-all">
                        [karasuno_board id="1"]
                      </pre>
                    </div>

                    <div className="space-y-3">
                      <h4 className="font-bold text-slate-700 dark:text-slate-350 flex items-center gap-1.5">
                        <Settings className="w-4 h-4 text-brand-500" />
                        ۲. نمایش پیشخوان عمومی (Dashboard):
                      </h4>
                      <p>جهت رندر کردن لیست کلیه بوردها و پوشه‌ها برای تعامل مستقیم کاربران عمومی یا مشتریان، شورت‌کد زیر را قرار دهید:</p>
                      <pre className="bg-slate-950 text-emerald-400 p-3 rounded-xl font-mono text-xs select-all">
                        [karasuno_dashboard]
                      </pre>
                    </div>

                    <div className="space-y-3">
                      <h4 className="font-bold text-slate-700 dark:text-slate-350 flex items-center gap-1.5">
                        <Users className="w-4 h-4 text-brand-500" />
                        ۳. نمایش کارهای من (My Tasks):
                      </h4>
                      <p>جهت رندر کردن تسک‌های محول شده به کاربری که در حال حاضر به سیستم وارد شده است، از شورت‌کد زیر استفاده کنید:</p>
                      <pre className="bg-slate-950 text-emerald-400 p-3 rounded-xl font-mono text-xs select-all">
                        [karasuno_my_tasks]
                      </pre>
                    </div>

                    <div className="bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-4 rounded-2xl mt-4">
                      <p className="font-bold text-slate-700 dark:text-slate-300 mb-1">یکپارچگی با المنتور (Elementor Integration):</p>
                      <p className="text-slate-500 dark:text-slate-400">
                        علاوه بر شورت‌کدها، هر ۳ ابزارک به طور کاملاً پیش‌فرض به صورت ویجت‌های درگ‌اند-دراپ بومی المنتور در دسته <strong>Karasuno Project Manager</strong> قرار دارند و بدون نیاز به نوشتن شورت‌کد در المنتور قابل جایگذاری و رندر هستند.
                      </p>
                    </div>
                  </div>
                </div>
              )}


              {/* SMTP Tab */}
              {activeTab === 'smtp' && (
                <form onSubmit={handleSaveSmtp} className="space-y-5">
                  <h3 className="text-lg font-bold border-b border-slate-100 dark:border-slate-800 pb-3">تنظیمات ایمیل و SMTP</h3>
                  <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <Input
                      label="آدرس هاست SMTP"
                      value={smtpState.smtp_host}
                      onChange={(e) => setSmtpState({ ...smtpState, smtp_host: e.target.value })}
                      placeholder="e.g., smtp.mailtrap.io"
                    />
                    <Input
                      label="پورت SMTP"
                      type="number"
                      value={smtpState.smtp_port}
                      onChange={(e) => setSmtpState({ ...smtpState, smtp_port: parseInt(e.target.value, 10) })}
                      placeholder="e.g., 587"
                    />
                    <Input
                      label="نام کاربری SMTP"
                      value={smtpState.smtp_username}
                      onChange={(e) => setSmtpState({ ...smtpState, smtp_username: e.target.value })}
                    />
                    <Input
                      label="رمز عبور SMTP"
                      type="password"
                      value={smtpState.smtp_password}
                      onChange={(e) => setSmtpState({ ...smtpState, smtp_password: e.target.value })}
                    />
                    <Input
                      label="فرستنده ایمیل (From Email)"
                      value={smtpState.smtp_from_email}
                      onChange={(e) => setSmtpState({ ...smtpState, smtp_from_email: e.target.value })}
                    />
                    <Input
                      label="نام فرستنده (From Name)"
                      value={smtpState.smtp_from_name}
                      onChange={(e) => setSmtpState({ ...smtpState, smtp_from_name: e.target.value })}
                    />
                  </div>

                  <div className="border-t border-slate-100 dark:border-slate-800 pt-4 mt-4 space-y-4">
                    <h4 className="text-sm font-bold">تست ارسال ایمیل</h4>
                    <div className="flex gap-3">
                      <input
                        type="email"
                        placeholder="ایمیل گیرنده..."
                        value={testEmail}
                        onChange={(e) => setTestEmail(e.target.value)}
                        className="bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-1.5 text-sm flex-1 text-slate-800 dark:text-slate-200"
                      />
                      <Button
                        type="button"
                        onClick={handleTestSmtp}
                        isLoading={testSmtpMutation.isLoading}
                        className="flex items-center gap-1.5 bg-slate-800 dark:bg-slate-700 hover:bg-slate-700 dark:hover:bg-slate-600"
                      >
                        <Send className="w-3.5 h-3.5" />
                        ارسال ایمیل تست
                      </Button>
                    </div>
                  </div>

                  <Button type="submit" isLoading={updateSettings.isLoading} className="flex items-center gap-2">
                    <Save className="w-4 h-4" />
                    ذخیره تنظیمات SMTP
                  </Button>
                </form>
              )}

              {/* Cloud Storage Tab */}
              {activeTab === 'storage' && (
                <form onSubmit={handleSaveStorage} className="space-y-5">
                  <h3 className="text-lg font-bold border-b border-slate-100 dark:border-slate-800 pb-3">تنظیمات ذخیره‌سازی ابری</h3>
                  <div className="space-y-4">
                    <div>
                      <label className="block text-xs font-semibold text-slate-500 mb-1.5">نوع فضای ذخیره‌سازی</label>
                      <select
                        value={storageState.storage_type}
                        onChange={(e) => setStorageState({ ...storageState, storage_type: e.target.value })}
                        className="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2 text-sm text-slate-800 dark:text-slate-200"
                      >
                        <option value="local">هاست محلی (Local Server)</option>
                        <option value="s3">آمازون S3 / سازگار با S3 (مانند Cloudflare R2)</option>
                      </select>
                    </div>

                    {storageState.storage_type === 's3' && (
                      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <Input
                          label="Access Key ID"
                          value={storageState.s3_key}
                          onChange={(e) => setStorageState({ ...storageState, s3_key: e.target.value })}
                        />
                        <Input
                          label="Secret Access Key"
                          type="password"
                          value={storageState.s3_secret}
                          onChange={(e) => setStorageState({ ...storageState, s3_secret: e.target.value })}
                        />
                        <Input
                          label="Region"
                          value={storageState.s3_region}
                          onChange={(e) => setStorageState({ ...storageState, s3_region: e.target.value })}
                        />
                        <Input
                          label="Bucket Name"
                          value={storageState.s3_bucket}
                          onChange={(e) => setStorageState({ ...storageState, s3_bucket: e.target.value })}
                        />
                        <div className="md:col-span-2">
                          <Input
                            label="Custom Endpoint URL (برای سرویس‌های غیر آمازون)"
                            value={storageState.s3_endpoint}
                            onChange={(e) => setStorageState({ ...storageState, s3_endpoint: e.target.value })}
                            placeholder="e.g., https://<account_id>.r2.cloudflarestorage.com"
                          />
                        </div>
                      </div>
                    )}
                  </div>

                  <div className="border-t border-slate-100 dark:border-slate-800 pt-4 mt-4 flex items-center justify-between">
                    <Button
                      type="button"
                      onClick={handleTestStorage}
                      isLoading={testStorageMutation.isLoading}
                      className="bg-slate-800 dark:bg-slate-700 hover:bg-slate-700 dark:hover:bg-slate-600"
                    >
                      تست اتصال به ذخیره‌ساز
                    </Button>

                    <Button type="submit" isLoading={updateSettings.isLoading} className="flex items-center gap-2">
                      <Save className="w-4 h-4" />
                      ذخیره تغییرات ذخیره‌سازی
                    </Button>
                  </div>
                </form>
              )}

              {/* Webhooks & API Tab */}
              {activeTab === 'webhooks' && (
                <div className="space-y-6">
                  {webhookBoardId !== null ? (
                    <WebhooksSettings boardId={webhookBoardId} onBack={() => setWebhookBoardId(null)} />
                  ) : (
                    <div className="space-y-6">
                      <h3 className="text-lg font-bold border-b border-slate-100 dark:border-slate-800 pb-3">وب‌هوک و کلیدهای API</h3>
                      
                      {/* Webhooks sub-section */}
                      <div className="space-y-3">
                        <h4 className="text-sm font-bold text-slate-700 dark:text-slate-300 flex items-center gap-2">
                          <Webhook className="w-4 h-4 text-brand-500" />
                          مدیریت وب‌هوک بوردها
                        </h4>
                        <p className="text-xs text-slate-500 dark:text-slate-400">
                          برای مدیریت وب‌هوک‌های خروجی، بورد مورد نظر خود را انتخاب کنید:
                        </p>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                          {(Array.isArray(boards) ? boards : []).map((board) => (
                            <button
                              key={board.id}
                              onClick={() => setWebhookBoardId(board.id)}
                              className="flex items-center justify-between p-3.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/80 rounded-xl hover:border-brand-500 transition text-right"
                            >
                              <div className="flex items-center gap-2.5">
                                <FolderOpen className="w-4 h-4 text-slate-400" />
                                <span className="text-xs font-semibold text-slate-750 dark:text-slate-350">{board.title}</span>
                              </div>
                              <span className="text-[10px] text-slate-400 font-semibold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 px-2 py-0.5 rounded-md">مدیریت وب‌هوک</span>
                            </button>
                          ))}
                        </div>
                      </div>

                      {/* API Keys sub-section */}
                      <div className="border-t border-slate-100 dark:border-slate-800 pt-5 space-y-4">
                        <h4 className="text-sm font-bold text-slate-700 dark:text-slate-300 flex items-center gap-2">
                          <Key className="w-4 h-4 text-brand-500" />
                          کلیدهای دسترسی API (REST Tokens)
                        </h4>
                        <p className="text-xs text-slate-500 dark:text-slate-400">
                          توکن‌های زیر را جهت اتصال برنامه‌های ثالث تولید و در درخواست‌ها به عنوان هدر <code className="font-mono bg-slate-100 dark:bg-slate-950 px-1 py-0.5 rounded">Authorization: Bearer kpm_api_...</code> ارسال کنید.
                        </p>

                        {/* Generated Key Info Alert */}
                        {generatedKey && (
                          <div className="p-4 bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-250/30 rounded-xl text-emerald-800 dark:text-emerald-350 space-y-2">
                            <p className="text-xs font-bold">کلید API با موفقیت تولید شد! لطفاً آن را کپی کنید؛ پس از بستن این صفحه دیگر نمایش داده نخواهد شد:</p>
                            <div className="flex items-center justify-between bg-white dark:bg-slate-900 border border-emerald-250/40 p-2.5 rounded-lg font-mono text-xs select-all">
                              <span>{generatedKey}</span>
                              <button
                                onClick={() => { navigator.clipboard.writeText(generatedKey); alert('کلید در کلیپ‌بورد کپی شد.'); }}
                                className="p-1 hover:bg-slate-100 dark:hover:bg-slate-800 rounded transition"
                              >
                                <Copy className="w-4 h-4 text-slate-500" />
                              </button>
                            </div>
                          </div>
                        )}

                        <form onSubmit={handleCreateKey} className="flex gap-3">
                          <input
                            type="text"
                            placeholder="نام کلید (مثلاً Zapier)..."
                            value={newKeyName}
                            onChange={(e) => setNewKeyName(e.target.value)}
                            className="bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-1.5 text-sm flex-1 text-slate-800 dark:text-slate-200"
                            required
                          />
                          <Button type="submit" isLoading={createApiKeyMutation.isLoading}>
                            تولید کلید جدید
                          </Button>
                        </form>

                        {isKeysLoading ? (
                          <div className="py-4 text-center animate-pulse text-xs text-slate-400">در حال بارگذاری کلیدها...</div>
                        ) : (
                          <div className="border border-slate-150 dark:border-slate-800 rounded-xl overflow-hidden">
                            <table className="w-full text-xs text-right">
                              <thead className="bg-slate-50 dark:bg-slate-950 border-b border-slate-150 dark:border-slate-800 text-slate-500 font-bold">
                                <tr>
                                  <th className="p-3">نام کلید</th>
                                  <th className="p-3">توکن</th>
                                  <th className="p-3">تاریخ ایجاد</th>
                                  <th className="p-3 text-center">عملیات</th>
                                </tr>
                              </thead>
                              <tbody className="divide-y divide-slate-150 dark:divide-slate-800">
                                {(Array.isArray(apiKeys) ? apiKeys : []).map((k) => (
                                  <tr key={k.id} className="hover:bg-slate-50/50 dark:hover:bg-slate-950/20">
                                    <td className="p-3 font-semibold">{k.name}</td>
                                    <td className="p-3 font-mono text-slate-500">{k.key_masked}</td>
                                    <td className="p-3 text-slate-400">{k.created_at}</td>
                                    <td className="p-3 text-center">
                                      <button
                                        onClick={() => handleDeleteKey(k.id)}
                                        className="p-1 hover:bg-red-50 dark:hover:bg-red-950/20 text-red-600 rounded transition"
                                      >
                                        <Trash2 className="w-4 h-4" />
                                      </button>
                                    </td>
                                  </tr>
                                ))}
                                {(Array.isArray(apiKeys) ? apiKeys.length : 0) === 0 && (
                                  <tr>
                                    <td colSpan={4} className="p-4 text-center text-slate-400">هیچ کلیدی ساخته نشده است.</td>
                                  </tr>
                                )}
                              </tbody>
                            </table>
                          </div>
                        )}
                      </div>
                    </div>
                  )}
                </div>
              )}

              {/* Portal Users Tab */}
              {activeTab === 'members' && (
                <div className="space-y-5">
                  <div className="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                    <h3 className="text-lg font-bold">دسترسی کاربران به تسک‌ها (پورتال)</h3>
                    <div className="flex items-center gap-2">
                      <button
                        type="button"
                        onClick={() => setSelectedPortalUsers(Array.isArray(portalUsers) ? portalUsers?.map((u: any) => u.id) : [])}
                        className="text-[11px] font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400 bg-brand-50 dark:bg-brand-500/10 border border-brand-500/20 px-2.5 py-1 rounded-lg transition"
                      >
                        انتخاب همه
                      </button>
                      <button
                        type="button"
                        onClick={() => setSelectedPortalUsers([])}
                        className="text-[11px] font-semibold text-slate-500 hover:text-slate-700 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 px-2.5 py-1 rounded-lg transition"
                      >
                        لغو انتخاب همه
                      </button>
                    </div>
                  </div>

                  <p className="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                    در این بخش می‌توانید مشخص کنید کدام‌یک از کاربران ثبت‌نام‌شده در وردپرس تیک دریافت دسترسی به مشاهده و مدیریت تسک‌ها در فرانت‌اند را داشته باشند. (مدیران اصلی سایت همیشه دسترسی کامل دارند).
                  </p>

                  <div className="relative">
                    <input
                      type="text"
                      placeholder="جستجوی کاربر بر اساس نام، نام کاربری یا ایمیل..."
                      value={userSearchQuery}
                      onChange={(e) => setUserSearchQuery(e.target.value)}
                      className="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-brand-500"
                    />
                  </div>

                  {isPortalUsersLoading ? (
                    <div className="py-8 text-center animate-pulse text-xs text-slate-400">در حال دریافت لیست کاربران...</div>
                  ) : (
                    <div className="space-y-3">
                      <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 max-h-[380px] overflow-y-auto p-1">
                        {(Array.isArray(portalUsers) ? portalUsers : [])
                          .filter((u: any) => {
                            if (!userSearchQuery.trim()) return true;
                            const q = userSearchQuery.toLowerCase();
                            return (
                              u.displayName?.toLowerCase().includes(q) ||
                              u.username?.toLowerCase().includes(q) ||
                              u.email?.toLowerCase().includes(q)
                            );
                          })
                          .map((user: any) => {
                            const isUserAllowed = user.isAdmin || selectedPortalUsers.includes(user.id);
                            return (
                              <label
                                key={user.id}
                                className={`flex items-center gap-3 p-3 rounded-2xl border cursor-pointer transition ${
                                  isUserAllowed
                                    ? 'bg-brand-50 dark:bg-brand-500/10 border-brand-500/40 shadow-sm'
                                    : 'bg-slate-50 dark:bg-slate-950 border-slate-200 dark:border-slate-800/80 hover:border-slate-300 dark:hover:border-slate-700'
                                }`}
                              >
                                <input
                                  type="checkbox"
                                  checked={isUserAllowed}
                                  disabled={user.isAdmin}
                                  onChange={() => togglePortalUser(user.id)}
                                  className="w-4 h-4 rounded border-slate-300 text-brand-500 focus:ring-brand-500 disabled:opacity-60"
                                />
                                <img
                                  src={user.avatar}
                                  alt={user.displayName}
                                  className="w-9 h-9 rounded-full border border-slate-200 dark:border-slate-800 object-cover"
                                />
                                <div className="text-right flex-1 min-w-0">
                                  <div className="flex items-center gap-1.5">
                                    <h4 className="text-xs font-bold text-slate-800 dark:text-white truncate">{user.displayName}</h4>
                                    {user.isAdmin && (
                                      <span className="text-[9px] bg-purple-100 text-purple-700 dark:bg-purple-950/50 dark:text-purple-300 px-1.5 py-0.5 rounded font-bold">
                                        مدیر کل
                                      </span>
                                    )}
                                  </div>
                                  <p className="text-[10px] text-slate-400 font-mono truncate">@{user.username} {user.roles?.length ? `• ${user.roles[0]}` : ''}</p>
                                </div>
                                <span className={`text-[10px] px-2 py-0.5 rounded-full font-semibold ${isUserAllowed ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400' : 'bg-slate-200 text-slate-600 dark:bg-slate-800 dark:text-slate-400'}`}>
                                  {isUserAllowed ? 'مجاز' : 'غیرمجاز'}
                                </span>
                              </label>
                            );
                          })}

                      </div>
                      <div className="flex items-center justify-between pt-3 border-t border-slate-100 dark:border-slate-800">
                        <span className="text-xs text-slate-400 font-semibold">
                          {selectedPortalUsers.length} کاربر دارای دسترسی به تسک‌ها
                        </span>
                        <Button
                          onClick={handleSavePortalUsers}
                          isLoading={updatePortalUsersMutation.isLoading}
                          className="flex items-center gap-2"
                        >
                          <Save className="w-4 h-4" />
                          ذخیره تغییرات دسترسی
                        </Button>
                      </div>
                    </div>
                  )}
                </div>
              )}



            </div>
          )}
        </div>
      </div>
    </div>
  );
};
