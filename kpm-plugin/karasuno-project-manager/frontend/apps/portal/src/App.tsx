import React, { useState, useEffect } from 'react';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { getRestEndpoint, getApiConfig, useAuthStatus } from '@kpm/api-client';
import { BoardList } from '../../admin/src/views/BoardList';
import { KanbanBoard } from '../../admin/src/views/KanbanBoard';
import { MyTasks } from '../../admin/src/views/MyTasks';
import { Button, Avatar } from '@kpm/ui';
import {
  Sun,
  Moon,
  Lock,
  ShieldAlert,
  LogIn,
  User,
  Eye,
  EyeOff,
  LogOut,
  AlertCircle,
  LayoutGrid,
  CheckSquare,
  Sparkles,
  Tag,
  Plus,
  FolderPlus,
  ArrowRight,
  UserPlus,
  Download,
  Upload,
  Table,
  Calendar as CalendarIcon,
  BarChart3,
  Webhook as WebhookIcon
} from 'lucide-react';

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      refetchOnWindowFocus: false,
      retry: 1,
    },
  },
});

interface AppProps {
  view: string;
  boardId: number | null;
}

const PortalContent: React.FC<AppProps> = ({ view, boardId }) => {
  const [activeBoardId, setActiveBoardId] = useState<number | null>(boardId);
  const [showMyTasks, setShowMyTasks] = useState(view === 'my-tasks');
  const [isDark, setIsDark] = useState(() => {
    if (typeof window !== 'undefined') {
      const stored = localStorage.getItem('kpm_dark_mode');
      if (stored !== null) return stored === '1';
      return window.matchMedia('(prefers-color-scheme: dark)').matches;
    }
    return false;
  });

  // Modal & View States for Universal Header
  const [isCreateBoardOpen, setIsCreateBoardOpen] = useState(false);
  const [isCreateFolderOpen, setIsCreateFolderOpen] = useState(false);
  const [kanbanView, setKanbanView] = useState<'kanban' | 'table' | 'calendar' | 'reports' | 'webhooks'>('kanban');
  const [kanbanActions, setKanbanActions] = useState<any>(null);
  const [myTasksTab, setMyTasksTab] = useState<'assigned' | 'today' | 'overdue'>('assigned');

  // Dynamic auth status check
  const { data: authStatus } = useAuthStatus();

  // User state
  const [currentUser, setCurrentUser] = useState(() => {
    return typeof window !== 'undefined' ? window.KarasunoConfig?.currentUser : null;
  });

  const [isPortalUser, setIsPortalUser] = useState(() => {
    return typeof window !== 'undefined' ? Boolean(window.KarasunoConfig?.isPortalUser) : false;
  });

  useEffect(() => {
    if (authStatus) {
      if (authStatus.loggedIn && authStatus.user) {
        setCurrentUser(authStatus.user);
        setIsPortalUser(Boolean(authStatus.isPortalUser));
      } else if (!authStatus.loggedIn) {
        setCurrentUser(null);
        setIsPortalUser(false);
      }
    }
  }, [authStatus]);

  // Handle Hash-based Deep Linking
  useEffect(() => {
    const parseAndApplyHash = () => {
      const hashStr = window.location.hash.replace(/^#\/?/, '');
      if (!hashStr) return;

      if (hashStr === 'my-tasks' || hashStr === 'view=my-tasks') {
        setShowMyTasks(true);
        setActiveBoardId(null);
        return;
      }

      if (hashStr === 'boards' || hashStr === 'view=boards') {
        setShowMyTasks(false);
        setActiveBoardId(null);
        return;
      }

      const params = new URLSearchParams(hashStr);
      const bId = params.get('board');
      if (bId) {
        setActiveBoardId(parseInt(bId, 10));
        setShowMyTasks(false);
      }
    };

    parseAndApplyHash();

    const handleHashChange = () => {
      parseAndApplyHash();
    };

    window.addEventListener('hashchange', handleHashChange);
    return () => window.removeEventListener('hashchange', handleHashChange);
  }, []);

  // Login form state
  const [loginUsername, setLoginUsername] = useState('');
  const [loginPassword, setLoginPassword] = useState('');
  const [rememberMe, setRememberMe] = useState(true);
  const [showPassword, setShowPassword] = useState(false);
  const [isLoggingIn, setIsLoggingIn] = useState(false);
  const [loginError, setLoginError] = useState('');

  useEffect(() => {
    document.body.classList.add('kpm-portal-active');
    return () => {
      document.body.classList.remove('kpm-portal-active');
    };
  }, []);

  const toggleDark = () => {
    setIsDark((prev) => {
      const next = !prev;
      localStorage.setItem('kpm_dark_mode', next ? '1' : '0');
      return next;
    });
  };

  const handleSelectBoard = (id: number) => {
    setActiveBoardId(id);
    setShowMyTasks(false);
    window.location.hash = `board=${id}`;
  };

  const handleViewMyTasks = () => {
    setShowMyTasks(true);
    setActiveBoardId(null);
    window.location.hash = 'my-tasks';
  };

  const handleViewBoards = () => {
    setActiveBoardId(null);
    setShowMyTasks(false);
    window.location.hash = 'boards';
  };

  const handleLoginSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!loginUsername.trim() || !loginPassword) {
      setLoginError('لطفاً نام کاربری و رمز عبور را وارد کنید.');
      return;
    }

    setIsLoggingIn(true);
    setLoginError('');

    try {
      const { nonce } = getApiConfig();
      const loginUrl = getRestEndpoint('auth/login');

      const res = await fetch(loginUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': nonce,
        },
        body: JSON.stringify({
          username: loginUsername,
          password: loginPassword,
          remember: rememberMe,
        }),
      });

      const json = await res.json();

      if (!res.ok || !json.success) {
        throw new Error(json.message || 'نام کاربری یا رمز عبور اشتباه است.');
      }

      // Update config & local state
      const responseData = json.data || json;
      if (window.KarasunoConfig) {
        window.KarasunoConfig.currentUser = responseData.user;
        window.KarasunoConfig.isPortalUser = responseData.isPortalUser;
        if (responseData.nonce) {
          window.KarasunoConfig.nonce = responseData.nonce;
          if ((window as any).wpApiSettings) (window as any).wpApiSettings.nonce = responseData.nonce;
        }
      }

      setCurrentUser(responseData.user);
      setIsPortalUser(responseData.isPortalUser);
      setLoginPassword('');
    } catch (err: any) {
      setLoginError(err.message || 'خطا در احراز هویت. لطفاً مجدداً تلاش کنید.');
    } finally {
      setIsLoggingIn(false);
    }
  };

  const handleLogout = async () => {
    try {
      const { nonce } = getApiConfig();
      const logoutUrl = getRestEndpoint('auth/logout');

      await fetch(logoutUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': nonce,
        },
      });

      if (window.KarasunoConfig) {
        window.KarasunoConfig.currentUser = undefined;
        window.KarasunoConfig.isPortalUser = false;
      }
      setCurrentUser(null);
      setIsPortalUser(false);
    } catch (err) {
      window.location.reload();
    }
  };

  const isLoggedIn = Boolean(currentUser && currentUser.id > 0);
  const pluginVersion = window.KarasunoConfig?.version || '2.2.8';

  return (
    <div className={isDark ? 'dark' : ''}>
      <div className={`karasuno-scope ${isDark ? 'dark' : ''} fixed inset-0 z-[999999] w-screen h-screen overflow-hidden bg-slate-50 dark:bg-slate-950 p-2 md:p-4 font-sans antialiased text-slate-850 dark:text-slate-100 flex flex-col relative`} dir="rtl">

        {/* Background glow effects */}
        <div className="absolute top-0 right-0 w-96 h-96 bg-brand-500/10 rounded-full blur-[120px] pointer-events-none" />
        <div className="absolute bottom-0 left-0 w-96 h-96 bg-cyan-500/10 rounded-full blur-[120px] pointer-events-none" />

        {/* Universal Top Header Command Bar */}
        <header className="mb-4 bg-white/90 dark:bg-slate-900/90 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-3 md:px-5 shadow-xl backdrop-blur-md flex flex-col gap-3 z-50 transition-all">
          {/* Row 1: Brand, Active Route & User Info */}
          <div className="flex flex-wrap items-center justify-between gap-3">
            {/* Right: Brand Logo + Active Route Indicator */}
            <div className="flex items-center gap-3">
              <div className="flex items-center gap-2.5">
                <div className="w-9 h-9 bg-brand-500 rounded-xl flex items-center justify-center text-white shadow-md shadow-brand-500/30">
                  <Sparkles className="w-5 h-5" />
                </div>
                <div>
                  <h1 className="text-sm md:text-base font-extrabold text-slate-850 dark:text-white leading-tight">
                    مدیریت پروژه کراسونو
                  </h1>
                  <span className="text-[10px] text-slate-400 dark:text-slate-500 font-medium block">
                    Karasuno PM Portal
                  </span>
                </div>
              </div>

              {/* Back Button if inside a board or My Tasks */}
              {(showMyTasks || activeBoardId !== null) && (
                <button
                  onClick={handleViewBoards}
                  className="flex items-center gap-1 px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700 transition"
                >
                  <ArrowRight className="w-3.5 h-3.5" />
                  <span>بازگشت به بوردها</span>
                </button>
              )}
            </div>

            {/* Left: User Profile & Dark Mode Toggle */}
            <div className="flex items-center gap-2.5">
              {isLoggedIn && (
                <div className="flex items-center gap-2 bg-slate-100/80 dark:bg-slate-800/80 border border-slate-200/60 dark:border-slate-700/60 p-1 pr-3 rounded-full">
                  <img src={currentUser?.avatar} alt={currentUser?.displayName} className="w-6 h-6 rounded-full object-cover border border-white dark:border-slate-700" />
                  <span className="text-xs font-bold text-slate-700 dark:text-slate-200">{currentUser?.displayName}</span>
                  <button
                    onClick={handleLogout}
                    className="p-1 text-slate-400 hover:text-red-500 rounded-full hover:bg-slate-200 dark:hover:bg-slate-700 transition"
                    title="خروج از حساب کاربری"
                  >
                    <LogOut className="w-3.5 h-3.5" />
                  </button>
                </div>
              )}

              <button
                onClick={toggleDark}
                className="bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 p-2 rounded-xl text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 transition shadow-sm"
                title={isDark ? 'حالت روز' : 'حالت شب'}
              >
                {isDark ? <Sun className="w-4 h-4 text-amber-500" /> : <Moon className="w-4 h-4 text-indigo-500" />}
              </button>
            </div>
          </div>

          {/* Row 2: Universal Contextual Actions Bar */}
          {isLoggedIn && isPortalUser && (
            <div className="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100 dark:border-slate-800/60 text-xs">
              
              {/* CASE 1: BOARD LIST VIEW */}
              {!showMyTasks && activeBoardId === null && (
                <>
                  <div className="flex items-center gap-1.5 bg-slate-100 dark:bg-slate-800/60 p-1 rounded-xl">
                    <button
                      onClick={handleViewBoards}
                      className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg font-bold bg-white dark:bg-slate-900 text-brand-600 dark:text-brand-400 shadow-sm"
                    >
                      <LayoutGrid className="w-3.5 h-3.5" />
                      <span>لیست بوردها</span>
                    </button>
                    <button
                      onClick={handleViewMyTasks}
                      className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg font-bold text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white"
                    >
                      <CheckSquare className="w-3.5 h-3.5" />
                      <span>کارهای من</span>
                    </button>
                  </div>

                  <div className="flex items-center gap-2">
                    <Button
                      variant="ghost"
                      size="sm"
                      onClick={() => setIsCreateFolderOpen(true)}
                      className="flex items-center gap-1.5 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200"
                    >
                      <FolderPlus className="w-3.5 h-3.5 text-slate-500" />
                      <span>پوشه جدید</span>
                    </Button>
                    <Button
                      size="sm"
                      onClick={() => setIsCreateBoardOpen(true)}
                      className="flex items-center gap-1.5"
                    >
                      <Plus className="w-3.5 h-3.5" />
                      <span>ساخت بورد جدید</span>
                    </Button>
                  </div>
                </>
              )}

              {/* CASE 2: KANBAN BOARD VIEW */}
              {!showMyTasks && activeBoardId !== null && (
                <>
                  {/* View Switcher Tabs */}
                  <div className="flex items-center gap-1 bg-slate-100 dark:bg-slate-800/60 p-1 rounded-xl overflow-x-auto">
                    {[
                      { id: 'kanban', label: 'کانبان', icon: LayoutGrid },
                      { id: 'table', label: 'جدول', icon: Table },
                      { id: 'calendar', label: 'تقویم', icon: CalendarIcon },
                      { id: 'reports', label: 'گزارشات', icon: BarChart3 },
                      { id: 'webhooks', label: 'وب‌هوک', icon: WebhookIcon },
                    ].map(v => (
                      <button
                        key={v.id}
                        onClick={() => setKanbanView(v.id as any)}
                        className={`flex items-center gap-1 px-2.5 py-1 rounded-lg font-semibold transition ${
                          kanbanView === v.id
                            ? 'bg-white dark:bg-slate-900 text-brand-600 dark:text-brand-400 shadow-sm font-bold'
                            : 'text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'
                        }`}
                      >
                        <v.icon className="w-3.5 h-3.5" />
                        <span>{v.label}</span>
                      </button>
                    ))}
                  </div>

                  {/* Board Actions */}
                  <div className="flex flex-wrap items-center gap-2">
                    {/* Members Avatars */}
                    {kanbanActions?.members && kanbanActions.members.length > 0 && (
                      <div className="flex -space-x-1.5 items-center pl-2 border-l border-slate-200 dark:border-slate-800">
                        {kanbanActions.members.map((m: any) => (
                          <Avatar key={m.id} src={m.avatar} name={m.displayName} size="xs" className="border" />
                        ))}
                      </div>
                    )}

                    <Button
                      variant="ghost"
                      size="sm"
                      onClick={() => kanbanActions?.onOpenAddMember()}
                      className="flex items-center gap-1 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200"
                      title="افزودن عضو جدید"
                    >
                      <UserPlus className="w-3.5 h-3.5 text-slate-500" />
                      <span className="hidden sm:inline">افزودن عضو</span>
                    </Button>

                    {kanbanActions?.isPro && (
                      <>
                        <Button
                          variant="ghost"
                          size="sm"
                          onClick={() => kanbanActions?.onExportCsv()}
                          className="flex items-center gap-1 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200"
                        >
                          <Download className="w-3.5 h-3.5 text-slate-500" />
                          <span className="hidden sm:inline">خروجی CSV</span>
                        </Button>

                        <label className="flex items-center gap-1 cursor-pointer text-xs font-semibold px-2.5 py-1 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-xl transition-all text-slate-700 dark:text-slate-200">
                          <Upload className="w-3.5 h-3.5 text-slate-500" />
                          <span className="hidden sm:inline">{kanbanActions?.isImporting ? 'در حال...' : 'ورودی CSV'}</span>
                          <input type="file" accept=".csv" onChange={(e) => kanbanActions?.onImportCsv(e)} className="hidden" disabled={kanbanActions?.isImporting} />
                        </label>
                      </>
                    )}

                    <Button
                      size="sm"
                      onClick={() => kanbanActions?.onOpenAddStage()}
                      className="flex items-center gap-1"
                    >
                      <Plus className="w-3.5 h-3.5" />
                      <span>افزودن ستون</span>
                    </Button>
                  </div>
                </>
              )}

              {/* CASE 3: MY TASKS VIEW */}
              {showMyTasks && (
                <div className="flex items-center gap-1.5 bg-slate-100 dark:bg-slate-800/60 p-1 rounded-xl">
                  {[
                    { id: 'assigned', label: 'همه کارهای واگذار شده' },
                    { id: 'today', label: 'کارهای امروز' },
                    { id: 'overdue', label: 'کارهای به تعویق افتاده' },
                  ].map(tab => (
                    <button
                      key={tab.id}
                      onClick={() => setMyTasksTab(tab.id as any)}
                      className={`px-3 py-1.5 rounded-lg text-xs font-bold transition ${
                        myTasksTab === tab.id
                          ? 'bg-white dark:bg-slate-900 text-brand-600 dark:text-brand-400 shadow-sm'
                          : 'text-slate-600 dark:text-slate-400 hover:text-slate-900'
                      }`}
                    >
                      {tab.label}
                    </button>
                  ))}
                </div>
              )}

            </div>
          )}
        </header>

        {/* Guard 1: Dedicated In-App WP Login Form */}
        {!isLoggedIn ? (
          <div className="flex-1 flex items-center justify-center p-4">
            <div className="max-w-md w-full bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-3xl p-8 shadow-2xl space-y-6 relative overflow-hidden backdrop-blur-md">
              <div className="text-center space-y-2">
                <div className="w-16 h-16 bg-brand-50 dark:bg-brand-500/10 border border-brand-500/20 rounded-2xl flex items-center justify-center mx-auto text-brand-500 shadow-inner mb-3">
                  <Lock className="w-8 h-8" />
                </div>
                <h2 className="text-2xl font-bold text-slate-900 dark:text-white">ورود به سامانه کارهای کراسونو</h2>
                <p className="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                  لطفاً نام کاربری و رمز عبور حساب کاربری خود در سایت را وارد کنید:
                </p>
              </div>

              {loginError && (
                <div className="flex items-center gap-2.5 p-3.5 bg-red-50 dark:bg-red-950/20 border border-red-200 dark:border-red-900/40 rounded-2xl text-red-700 dark:text-red-300 text-xs">
                  <AlertCircle className="w-4 h-4 flex-shrink-0" />
                  <span>{loginError}</span>
                </div>
              )}

              <form onSubmit={handleLoginSubmit} className="space-y-4">
                <div>
                  <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    نام کاربری یا آدرس ایمیل
                  </label>
                  <div className="relative">
                    <input
                      type="text"
                      value={loginUsername}
                      onChange={(e) => setLoginUsername(e.target.value)}
                      placeholder="نام کاربری یا ایمیل..."
                      className="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-2xl px-4 py-3 text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:border-brand-500 transition"
                      required
                    />
                    <User className="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5" />
                  </div>
                </div>

                <div>
                  <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    رمز عبور
                  </label>
                  <div className="relative">
                    <input
                      type={showPassword ? 'text' : 'password'}
                      value={loginPassword}
                      onChange={(e) => setLoginPassword(e.target.value)}
                      placeholder="••••••••"
                      className="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-2xl px-4 py-3 text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:border-brand-500 transition"
                      required
                    />
                    <button
                      type="button"
                      onClick={() => setShowPassword(!showPassword)}
                      className="absolute left-3.5 top-3.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition"
                    >
                      {showPassword ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                    </button>
                  </div>
                </div>

                <div className="flex items-center justify-between pt-1">
                  <label className="flex items-center gap-2 cursor-pointer">
                    <input
                      type="checkbox"
                      checked={rememberMe}
                      onChange={(e) => setRememberMe(e.target.checked)}
                      className="w-4 h-4 rounded border-slate-300 text-brand-500 focus:ring-brand-500"
                    />
                    <span className="text-xs text-slate-600 dark:text-slate-400">مرا به خاطر بسپار</span>
                  </label>
                </div>

                <button
                  type="submit"
                  disabled={isLoggingIn}
                  className="inline-flex items-center justify-center gap-2.5 w-full bg-brand-500 hover:bg-brand-600 text-white font-bold py-3.5 px-6 rounded-2xl shadow-lg shadow-brand-500/25 transition text-sm disabled:opacity-50"
                >
                  {isLoggingIn ? (
                    <span className="animate-pulse">در حال بررسی اطلاعات...</span>
                  ) : (
                    <>
                      <LogIn className="w-4 h-4" />
                      ورود به سامانه
                    </>
                  )}
                </button>
              </form>
            </div>
          </div>
        ) : !isPortalUser ? (
          /* Guard 2: Logged in, but access not granted by Admin in settings */
          <div className="flex-1 flex items-center justify-center p-4">
            <div className="max-w-md w-full bg-white dark:bg-slate-900 border border-amber-200 dark:border-amber-900/40 rounded-3xl p-8 shadow-2xl text-center space-y-6 relative overflow-hidden backdrop-blur-md">
              <div className="w-16 h-16 bg-amber-50 dark:bg-amber-500/10 border border-amber-500/20 rounded-2xl flex items-center justify-center mx-auto text-amber-500">
                <ShieldAlert className="w-8 h-8" />
              </div>
              <div className="space-y-2">
                <h2 className="text-xl font-bold text-slate-900 dark:text-white">عدم دسترسی به تسک‌ها</h2>
                <p className="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                  حساب کاربری شما (<span className="font-semibold text-slate-700 dark:text-slate-200">@{currentUser?.username}</span>) به وردپرس وارد شده است، اما هنوز اجازه دسترسی به تسک‌ها در تنظیمات افزونه برای شما فعال نشده است.
                </p>
                <p className="text-[11px] text-slate-400 dark:text-slate-500">
                  لطفاً جهت فعال‌سازی تیک دسترسی با مدیر سایت تماس بگیرید.
                </p>
              </div>
              {currentUser && (
                <div className="flex items-center justify-between p-3 bg-slate-50 dark:bg-slate-950 rounded-2xl border border-slate-200 dark:border-slate-800">
                  <div className="flex items-center gap-3">
                    <img src={currentUser.avatar} alt={currentUser.displayName} className="w-9 h-9 rounded-full object-cover border border-slate-200 dark:border-slate-800" />
                    <div className="text-right">
                      <p className="text-xs font-bold text-slate-800 dark:text-slate-200">{currentUser.displayName}</p>
                      <p className="text-[10px] text-slate-400">{currentUser.email}</p>
                    </div>
                  </div>
                  <button
                    onClick={handleLogout}
                    className="text-xs text-red-500 hover:text-red-600 font-semibold px-2.5 py-1 bg-red-50 dark:bg-red-950/20 rounded-lg transition"
                  >
                    خروج
                  </button>
                </div>
              )}
            </div>
          </div>
        ) : (
          /* Authorized User Content — 100% Full Width Body */
          <div className="flex-1 h-full min-h-0 overflow-y-auto w-full max-w-none bg-white dark:bg-slate-900 border border-slate-200/60 dark:border-slate-800 rounded-3xl p-4 md:p-6 shadow-xl relative backdrop-blur-md flex flex-col">
            {showMyTasks ? (
              <MyTasks
                onBack={handleViewBoards}
                activeTab={myTasksTab}
                setActiveTab={setMyTasksTab}
              />
            ) : activeBoardId === null ? (
              <BoardList
                onSelectBoard={handleSelectBoard}
                onViewMyTasks={handleViewMyTasks}
                onViewSettings={() => {}} // Hidden in public portal
                isCreateBoardOpen={isCreateBoardOpen}
                setIsCreateBoardOpen={setIsCreateBoardOpen}
                isCreateFolderOpen={isCreateFolderOpen}
                setIsCreateFolderOpen={setIsCreateFolderOpen}
              />
            ) : (
              <KanbanBoard
                boardId={activeBoardId}
                onBack={handleViewBoards}
                currentView={kanbanView}
                setCurrentView={setKanbanView}
                onHeaderActionsReady={setKanbanActions}
              />
            )}
          </div>
        )}

        {/* Footer Bar showing Plugin Version */}
        <footer className="mt-4 pt-2 border-t border-slate-200/40 dark:border-slate-800/40 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-400 dark:text-slate-500 z-50">
          <div className="flex items-center gap-2">
            <span>سامانه مدیریت پروژه کراسونو</span>
            <span>•</span>
            <span>طراحی و پیاده‌سازی اختصاصی</span>
          </div>
          <div className="flex items-center gap-1.5 bg-slate-200/50 dark:bg-slate-800/50 px-2.5 py-1 rounded-full text-[11px] font-mono text-slate-600 dark:text-slate-400">
            <Tag className="w-3 h-3 text-brand-500" />
            <span>نسخه {pluginVersion}</span>
          </div>
        </footer>
      </div>
    </div>
  );
};

const App: React.FC<AppProps> = (props) => {
  return (
    <QueryClientProvider client={queryClient}>
      <PortalContent {...props} />
    </QueryClientProvider>
  );
};

export default App;
