import React, { useState, useEffect } from 'react';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { BoardList } from './views/BoardList';
import { KanbanBoard } from './views/KanbanBoard';
import { MyTasks } from './views/MyTasks';
import { SettingsPanel } from './views/SettingsPanel';
import { Button, Avatar } from '@kpm/ui';
import {
  Sun,
  Moon,
  Tag,
  LayoutGrid,
  CheckSquare,
  Sparkles,
  Settings as SettingsIcon,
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

const App: React.FC = () => {
  const [currentBoardId, setCurrentBoardId] = useState<number | null>(null);
  const [showMyTasks, setShowMyTasks] = useState(false);
  const [showSettings, setShowSettings] = useState(() => {
    if (typeof window !== 'undefined') {
      const params = new URLSearchParams(window.location.search);
      return params.get('page') === 'karasuno-project-manager-settings';
    }
    return false;
  });

  const [isDark, setIsDark] = useState(() => {
    if (typeof window !== 'undefined') {
      const stored = localStorage.getItem('kpm_dark_mode');
      if (stored !== null) return stored === '1';
      return window.matchMedia('(prefers-color-scheme: dark)').matches;
    }
    return false;
  });

  // Modal & View States for Universal Header in Admin
  const [isCreateBoardOpen, setIsCreateBoardOpen] = useState(false);
  const [isCreateFolderOpen, setIsCreateFolderOpen] = useState(false);
  const [kanbanView, setKanbanView] = useState<'kanban' | 'table' | 'calendar' | 'reports' | 'webhooks'>('kanban');
  const [kanbanActions, setKanbanActions] = useState<any>(null);
  const [myTasksTab, setMyTasksTab] = useState<'assigned' | 'today' | 'overdue'>('assigned');

  // Handle Hash-based Deep Linking in Admin
  useEffect(() => {
    const parseAndApplyHash = () => {
      const hashStr = window.location.hash.replace(/^#\/?/, '');
      if (!hashStr) return;

      if (hashStr === 'my-tasks' || hashStr === 'view=my-tasks') {
        setShowMyTasks(true);
        setShowSettings(false);
        setCurrentBoardId(null);
        return;
      }

      if (hashStr === 'settings' || hashStr === 'view=settings') {
        setShowSettings(true);
        setShowMyTasks(false);
        setCurrentBoardId(null);
        return;
      }

      if (hashStr === 'boards' || hashStr === 'view=boards') {
        setShowMyTasks(false);
        setShowSettings(false);
        setCurrentBoardId(null);
        return;
      }

      const params = new URLSearchParams(hashStr);
      const bId = params.get('board');
      if (bId) {
        setCurrentBoardId(parseInt(bId, 10));
        setShowMyTasks(false);
        setShowSettings(false);
      }
    };

    parseAndApplyHash();

    const handleHashChange = () => {
      parseAndApplyHash();
    };

    window.addEventListener('hashchange', handleHashChange);
    return () => window.removeEventListener('hashchange', handleHashChange);
  }, []);

  const toggleDark = () => {
    setIsDark((prev) => {
      const next = !prev;
      localStorage.setItem('kpm_dark_mode', next ? '1' : '0');
      return next;
    });
  };

  const handleSelectBoard = (id: number) => {
    setCurrentBoardId(id);
    setShowMyTasks(false);
    setShowSettings(false);
    window.location.hash = `board=${id}`;
  };

  const handleViewMyTasks = () => {
    setShowMyTasks(true);
    setShowSettings(false);
    setCurrentBoardId(null);
    window.location.hash = 'my-tasks';
  };

  const handleViewSettings = () => {
    setShowSettings(true);
    setShowMyTasks(false);
    setCurrentBoardId(null);
    window.location.hash = 'settings';
  };

  const handleBackToBoards = () => {
    setCurrentBoardId(null);
    setShowMyTasks(false);
    setShowSettings(false);
    window.location.hash = 'boards';
  };

  const pluginVersion = window.KarasunoConfig?.version || '2.2.8';

  return (
    <QueryClientProvider client={queryClient}>
      <div className={`karasuno-scope ${isDark ? 'dark' : ''} min-h-[600px] w-full max-w-none bg-slate-50 dark:bg-slate-950 p-4 md:p-6 font-sans antialiased text-slate-850 dark:text-slate-100 flex flex-col relative`}>
        {/* Glow decorative blur elements */}
        <div className="absolute top-0 right-0 w-80 h-80 bg-brand-500/5 rounded-full blur-[100px] pointer-events-none" />
        <div className="absolute bottom-0 left-0 w-80 h-80 bg-cyan-500/5 rounded-full blur-[100px] pointer-events-none" />

        {/* Universal Top Header Bar in Admin */}
        <header className="mb-4 bg-white/90 dark:bg-slate-900/90 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-3 md:px-5 shadow-xl backdrop-blur-md flex flex-col gap-3 z-50 transition-all">
          {/* Row 1: Brand & Theme */}
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div className="flex items-center gap-3">
              <div className="flex items-center gap-2.5">
                <div className="w-9 h-9 bg-brand-500 rounded-xl flex items-center justify-center text-white shadow-md shadow-brand-500/30">
                  <Sparkles className="w-5 h-5" />
                </div>
                <div>
                  <h1 className="text-sm md:text-base font-extrabold text-slate-850 dark:text-white leading-tight">
                    پنل مدیریت پروژه کراسونو
                  </h1>
                  <span className="text-[10px] text-slate-400 dark:text-slate-500 font-medium block">
                    Karasuno Admin Dashboard
                  </span>
                </div>
              </div>

              {(showSettings || showMyTasks || currentBoardId !== null) && (
                <button
                  onClick={handleBackToBoards}
                  className="flex items-center gap-1 px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700 transition"
                >
                  <ArrowRight className="w-3.5 h-3.5" />
                  <span>بازگشت به بوردها</span>
                </button>
              )}
            </div>

            <div className="flex items-center gap-2.5">
              <button
                onClick={toggleDark}
                className="bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 p-2 rounded-xl text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 transition shadow-sm"
                title={isDark ? 'حالت روز' : 'حالت شب'}
              >
                {isDark ? <Sun className="w-4 h-4 text-amber-500" /> : <Moon className="w-4 h-4 text-indigo-500" />}
              </button>
            </div>
          </div>

          {/* Row 2: Universal Actions Toolbar */}
          <div className="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100 dark:border-slate-800/60 text-xs">
            
            {/* CASE 1: BOARD LIST VIEW */}
            {!showSettings && !showMyTasks && currentBoardId === null && (
              <>
                <div className="flex items-center gap-1.5 bg-slate-100 dark:bg-slate-800/60 p-1 rounded-xl">
                  <button
                    onClick={handleBackToBoards}
                    className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg font-bold bg-white dark:bg-slate-900 text-brand-600 dark:text-brand-400 shadow-sm"
                  >
                    <LayoutGrid className="w-3.5 h-3.5" />
                    <span>بوردها</span>
                  </button>
                  <button
                    onClick={handleViewMyTasks}
                    className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg font-bold text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white"
                  >
                    <CheckSquare className="w-3.5 h-3.5" />
                    <span>کارهای من</span>
                  </button>
                  <button
                    onClick={handleViewSettings}
                    className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg font-bold text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white"
                  >
                    <SettingsIcon className="w-3.5 h-3.5" />
                    <span>تنظیمات</span>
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
            {!showSettings && !showMyTasks && currentBoardId !== null && (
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
        </header>

        {/* Content Container — 100% Full Width & Full Height Fit */}
        <div className="flex-1 h-full min-h-0 overflow-y-auto w-full max-w-none bg-white dark:bg-slate-900 border border-slate-200/60 dark:border-slate-800 rounded-3xl p-4 md:p-6 shadow-xl relative backdrop-blur-md flex flex-col">
          {showSettings ? (
            <SettingsPanel onBack={handleBackToBoards} />
          ) : showMyTasks ? (
            <MyTasks
              onBack={handleBackToBoards}
              activeTab={myTasksTab}
              setActiveTab={setMyTasksTab}
            />
          ) : currentBoardId === null ? (
            <BoardList
              onSelectBoard={handleSelectBoard}
              onViewMyTasks={handleViewMyTasks}
              onViewSettings={handleViewSettings}
              isCreateBoardOpen={isCreateBoardOpen}
              setIsCreateBoardOpen={setIsCreateBoardOpen}
              isCreateFolderOpen={isCreateFolderOpen}
              setIsCreateFolderOpen={setIsCreateFolderOpen}
            />
          ) : (
            <KanbanBoard
              boardId={currentBoardId}
              onBack={handleBackToBoards}
              currentView={kanbanView}
              setCurrentView={setKanbanView}
              onHeaderActionsReady={setKanbanActions}
            />
          )}
        </div>

        {/* Footer Bar showing Plugin Version */}
        <footer className="mt-4 pt-3 border-t border-slate-200/60 dark:border-slate-800/60 flex items-center justify-between text-xs text-slate-400 dark:text-slate-500">
          <div className="flex items-center gap-2">
            <span>مدیریت پروژه کراسونو (Karasuno Project Manager)</span>
          </div>
          <div className="flex items-center gap-1.5 bg-slate-200/60 dark:bg-slate-800/60 px-2.5 py-1 rounded-full text-[11px] font-mono text-slate-600 dark:text-slate-400">
            <Tag className="w-3 h-3 text-brand-500" />
            <span>نسخه {pluginVersion}</span>
          </div>
        </footer>
      </div>
    </QueryClientProvider>
  );
};

export default App;
