import React, { useState, useEffect } from 'react';
import {
  useBoard,
  useCreateStage,
  useDeleteStage,
  useCreateTask,
  useMoveTask,
  useBoardMembers,
  useAddBoardMember,
  useGlobalUsers,
  useLicenseStatus,
  getApiConfig,
  Stage,
  Task
} from '@kpm/api-client';
import { Button, Modal, Input, Avatar, Badge, Dropdown, formatShamsiDate } from '@kpm/ui';
import { TaskDrawer } from '../components/TaskDrawer';
import { TableView } from './TableView';
import { CalendarView } from './CalendarView';
import { ReportsView } from './ReportsView';
import { WebhooksSettings } from './WebhooksSettings';
import {
  DndContext,
  useSensor,
  useSensors,
  PointerSensor,
  DragEndEvent
} from '@dnd-kit/core';
import {
  SortableContext,
  verticalListSortingStrategy,
  useSortable
} from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import {
  ArrowLeft,
  Plus,
  UserPlus,
  Clock,
  MoreVertical,
  Upload,
  Download
} from 'lucide-react';

// Draggable Task Card Component
interface TaskCardProps {
  task: Task;
  onClick: () => void;
  boardMembers: any[] | undefined;
}

const TaskCard: React.FC<TaskCardProps> = ({ task, onClick, boardMembers }) => {
  const {
    attributes,
    listeners,
    setNodeRef,
    transform,
    transition,
    isDragging
  } = useSortable({
    id: `task-${task.id}`,
    data: {
      type: 'task',
      task
    }
  });

  const style = {
    transform: CSS.Transform.toString(transform),
    transition,
    opacity: isDragging ? 0.5 : 1,
  };

  const getPriorityBadge = (p: string) => {
    switch (p) {
      case 'high': return <Badge variant="danger">مهم</Badge>;
      case 'medium': return <Badge variant="warning">متوسط</Badge>;
      default: return <Badge variant="gray">کم</Badge>;
    }
  };

  const safeMembers = Array.isArray(boardMembers) ? boardMembers : [];
  const taskAssignees = safeMembers.filter(m => Array.isArray(task.assignee_ids) && task.assignee_ids.includes(m.id));


  return (
    <div
      ref={setNodeRef}
      style={style}
      {...attributes}
      {...listeners}
      onClick={onClick}
      className="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-xl p-4 shadow-sm hover:shadow-md transition-all cursor-pointer space-y-3 relative group"
    >
      <div className="flex items-start justify-between">
        <h4 className="text-sm font-semibold text-slate-800 dark:text-slate-100 line-clamp-2">
          {task.title}
        </h4>
      </div>

      <div className="flex items-center justify-between border-t border-slate-50 dark:border-slate-800/40 pt-3 text-xs">
        <div className="flex items-center gap-1.5">
          {getPriorityBadge(task.priority)}
          {task.due_at && (
            <span className="text-slate-400 flex items-center gap-0.5">
              <Clock className="w-3.5 h-3.5" />
              {formatShamsiDate(task.due_at)}
            </span>
          )}
        </div>

        <div className="flex -space-x-1 items-center">
          {taskAssignees.map(a => (
            <Avatar key={a.id} src={a.avatar} name={a.displayName} size="xs" className="border" />
          ))}
        </div>
      </div>
    </div>
  );
};

// Droppable Stage Column Component
interface StageColumnProps {
  stage: Stage;
  tasks: Task[];
  onTaskClick: (task: Task) => void;
  onAddTask: (stageId: number) => void;
  onDeleteStage: (id: number) => void;
  boardMembers: any[] | undefined;
}

const StageColumn: React.FC<StageColumnProps> = ({
  stage,
  tasks,
  onTaskClick,
  onAddTask,
  onDeleteStage,
  boardMembers
}) => {
  return (
    <div className="w-72 bg-slate-50 dark:bg-slate-950/40 border border-slate-100 dark:border-slate-800 rounded-2xl p-4 flex flex-col h-full max-h-[75vh]">
      {/* Header */}
      <div className="flex items-center justify-between mb-4">
        <div className="flex items-center gap-2">
          <div className="w-3.5 h-3.5 rounded-full" style={{ backgroundColor: stage.color }} />
          <h3 className="text-sm font-bold text-slate-800 dark:text-slate-200">
            {stage.title}
          </h3>
          <span className="bg-slate-200/80 dark:bg-slate-800 text-slate-600 dark:text-slate-400 text-xs px-2 py-0.5 rounded-full font-semibold">
            {tasks.length}
          </span>
        </div>

        <Dropdown
          trigger={
            <button className="text-slate-400 hover:text-slate-700 dark:hover:text-slate-350 p-1 rounded-lg">
              <MoreVertical className="w-4 h-4" />
            </button>
          }
          items={[
            {
              label: 'حذف ستون',
              variant: 'danger',
              onClick: () => {
                if (window.confirm('آیا از حذف این ستون و تمام تسک‌های آن اطمینان دارید؟')) {
                  onDeleteStage(stage.id);
                }
              }
            }
          ]}
        />
      </div>

      {/* Task List */}
      <div className="flex-1 overflow-y-auto space-y-3 pr-1 pb-4">
        <SortableContext
          items={tasks.map(t => `task-${t.id}`)}
          strategy={verticalListSortingStrategy}
        >
          {tasks.map(task => (
            <TaskCard
              key={task.id}
              task={task}
              onClick={() => onTaskClick(task)}
              boardMembers={boardMembers}
            />
          ))}
        </SortableContext>

        {tasks.length === 0 && (
          <div className="text-center py-8 text-xs text-slate-400 dark:text-slate-500 border border-dashed border-slate-200 dark:border-slate-800 rounded-xl">
            تسک‌ها را اینجا بکشید
          </div>
        )}
      </div>

      {/* Add Task Trigger */}
      <Button
        variant="ghost"
        size="sm"
        onClick={() => onAddTask(stage.id)}
        className="w-full flex items-center justify-center gap-1 mt-2 text-slate-500 dark:text-slate-400"
      >
        <Plus className="w-4 h-4" />
        ایجاد تسک جدید
      </Button>
    </div>
  );
};

// Main Board View Component
interface KanbanBoardProps {
  boardId: number;
  onBack: () => void;
  currentView?: 'kanban' | 'table' | 'calendar' | 'reports' | 'webhooks';
  setCurrentView?: (view: 'kanban' | 'table' | 'calendar' | 'reports' | 'webhooks') => void;
  onHeaderActionsReady?: (actions: {
    onOpenAddStage: () => void;
    onOpenAddMember: () => void;
    onExportCsv: () => void;
    onImportCsv: (e: React.ChangeEvent<HTMLInputElement>) => void;
    isImporting: boolean;
    isPro: boolean;
    members: any[];
    boardTitle: string;
  }) => void;
}

export const KanbanBoard: React.FC<KanbanBoardProps> = ({
  boardId,
  onBack,
  currentView: externalCurrentView,
  setCurrentView: externalSetCurrentView,
  onHeaderActionsReady
}) => {
  const { data: board, isLoading } = useBoard(boardId);
  const { data: members } = useBoardMembers(boardId);
  const { data: globalUsers } = useGlobalUsers();

  // Mutations
  const createStageMutation = useCreateStage(boardId);
  const deleteStageMutation = useDeleteStage(boardId);
  const createTaskMutation = useCreateTask(boardId);
  const moveTaskMutation = useMoveTask(boardId);
  const addMemberMutation = useAddBoardMember(boardId);

  const { data: license } = useLicenseStatus();
  const isPro = !!license?.active;

  // States
  const [internalCurrentView, setInternalCurrentView] = useState<'kanban' | 'table' | 'calendar' | 'reports' | 'webhooks'>('kanban');
  const currentView = externalCurrentView || internalCurrentView;
  const setCurrentView = externalSetCurrentView || setInternalCurrentView;
  const [selectedTask, setSelectedTask] = useState<Task | null>(null);
  const [isTaskDrawerOpen, setIsTaskDrawerOpen] = useState(false);
  const [isImporting, setIsImporting] = useState(false);

  const handleCsvImport = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;

    setIsImporting(true);
    try {
      const { root, nonce } = getApiConfig();
      const url = `${root}karasuno/v1/boards/${boardId}/tasks/import`;
      const formData = new FormData();
      formData.append('file', file);

      const headers: Record<string, string> = {};
      if (nonce) {
        headers['X-WP-Nonce'] = nonce;
      }

      const res = await fetch(url, {
        method: 'POST',
        headers,
        body: formData,
      });

      if (!res.ok) {
        throw new Error('درون‌ریزی فایل با خطا مواجه شد.');
      }

      alert('فایل CSV با موفقیت درون‌ریزی شد!');
      window.location.reload();
    } catch (err: any) {
      alert(err.message || 'خطا در بارگذاری فایل.');
    } finally {
      setIsImporting(false);
    }
  };

  const handleCsvExport = () => {
    const { root, nonce } = getApiConfig();
    const url = `${root}karasuno/v1/boards/${boardId}/tasks/export?_wpnonce=${nonce}`;
    window.open(url, '_blank');
  };

  const [isAddStageOpen, setIsAddStageOpen] = useState(false);
  const [newStageTitle, setNewStageTitle] = useState('');
  const [newStageColor, setNewStageColor] = useState('#6b7280');

  const [isAddMemberOpen, setIsAddMemberOpen] = useState(false);
  const [newMemberInput, setNewMemberInput] = useState('');

  const [isAddTaskOpen, setIsAddTaskOpen] = useState(false);
  const [addTaskStageId, setAddTaskStageId] = useState<number | null>(null);
  const [newTaskTitle, setNewTaskTitle] = useState('');

  useEffect(() => {
    if (onHeaderActionsReady && board) {
      onHeaderActionsReady({
        onOpenAddStage: () => setIsAddStageOpen(true),
        onOpenAddMember: () => setIsAddMemberOpen(true),
        onExportCsv: handleCsvExport,
        onImportCsv: handleCsvImport,
        isImporting,
        isPro,
        members: Array.isArray(members) ? members : [],
        boardTitle: board.title || 'بورد'
      });
    }
  }, [board, members, isImporting, isPro]);

  // Sensors for DND
  const sensors = useSensors(
    useSensor(PointerSensor, {
      activationConstraint: {
        distance: 8, // prevent accidental drags on clicks
      },
    })
  );

  const handleDragEnd = async (event: DragEndEvent) => {
    const { active, over } = event;
    if (!over) return;

    // Parse active task ID
    const activeTaskId = parseInt(active.id.toString().replace('task-', ''), 10);
    const allTasks = board?.stages?.flatMap(s => s.tasks || []) || [];
    const activeTask = allTasks.find(t => t.id === activeTaskId);
    if (!activeTask) return;

    let targetStageId: number;
    let newPosition: number;

    // Case 1: Over another task card
    if (over.id.toString().startsWith('task-')) {
      const overTaskId = parseInt(over.id.toString().replace('task-', ''), 10);
      const overTask = allTasks.find(t => t.id === overTaskId);
      if (!overTask) return;

      targetStageId = (overTask as any).stage_id;

      // Find tasks in target stage and compute new position
      const stageTasks = allTasks
        .filter(t => (t as any).stage_id === targetStageId)
        .sort((a, b) => a.position - b.position);

      const overIndex = stageTasks.findIndex(t => t.id === overTaskId);
      const activeIndex = stageTasks.findIndex(t => t.id === activeTaskId);

      if (activeIndex === overIndex) return;

      if (overIndex === 0) {
        newPosition = stageTasks[0].position / 2;
      } else if (overIndex === stageTasks.length - 1) {
        newPosition = stageTasks[stageTasks.length - 1].position + 1000;
      } else {
        const prevPos = stageTasks[overIndex - 1].position;
        const nextPos = stageTasks[overIndex].position;
        newPosition = (prevPos + nextPos) / 2;
      }
    } else {
      // Case 2: Over a stage column directly
      return; // Handled simply or drag over stages.
    }

    try {
      await moveTaskMutation.mutateAsync({
        id: activeTaskId,
        to_stage_id: targetStageId,
        position: Math.round(newPosition)
      });
    } catch (err) {
      console.error(err);
    }
  };

  const handleCreateStage = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!newStageTitle.trim()) return;

    try {
      await createStageMutation.mutateAsync({
        title: newStageTitle,
        color: newStageColor
      });
      setIsAddStageOpen(false);
      setNewStageTitle('');
      setNewStageColor('#6b7280');
    } catch (err) {
      console.error(err);
    }
  };

  const handleCreateTask = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!newTaskTitle.trim() || !addTaskStageId) return;

    try {
      await createTaskMutation.mutateAsync({
        board_id: boardId,
        stage_id: addTaskStageId,
        title: newTaskTitle
      });
      setIsAddTaskOpen(false);
      setNewTaskTitle('');
      setAddTaskStageId(null);
    } catch (err) {
      console.error(err);
    }
  };

  const handleAddMember = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!newMemberInput.trim()) return;

    try {
      await addMemberMutation.mutateAsync({
        username_or_email: newMemberInput
      });
      setIsAddMemberOpen(false);
      setNewMemberInput('');
    } catch (err) {
      console.error(err);
    }
  };

  if (isLoading || !board) {
    return (
      <div className="w-full h-96 flex items-center justify-center">
        <div className="animate-spin rounded-full h-10 w-10 border-b-2 border-brand-500" />
      </div>
    );
  }

  // Pre-group tasks by stage
  const stages = Array.isArray(board.stages) ? board.stages : [];
  const safeMembers = Array.isArray(members) ? members : [];

  return (
    <div className="w-full flex flex-col h-full" dir="rtl">
      {/* Top Bar */}
      <div className="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-5 mb-6 px-4">
        <div className="flex items-center gap-4">
          <button
            onClick={onBack}
            className="text-slate-400 hover:text-slate-700 dark:hover:text-slate-300 p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
          >
            <ArrowLeft className="w-5 h-5 transform rotate-180" />
          </button>

          <div>
            <h2 className="text-xl font-bold text-slate-800 dark:text-white">
              {board.title}
            </h2>
            <p className="text-xs text-slate-500 dark:text-slate-400">
              {board.description || 'بدون توضیحات'}
            </p>
          </div>
        </div>

        {/* Member Panel & Action Button */}
        <div className="flex items-center gap-4">
          {/* Members Avatars List */}
          <div className="flex -space-x-1.5 items-center pl-4 border-l border-slate-150">
            {safeMembers.map(m => (
              <Avatar key={m.id} src={m.avatar} name={m.displayName} size="sm" className="border" />
            ))}

            <Button
              variant="ghost"
              size="sm"
              onClick={() => setIsAddMemberOpen(true)}
              className="w-8 h-8 rounded-full border border-dashed border-slate-300 p-0 flex items-center justify-center hover:bg-slate-50"
            >
              <UserPlus className="w-4 h-4 text-slate-400" />
            </Button>
          </div>

          {isPro && (
            <>
              <Button
                variant="ghost"
                size="sm"
                onClick={handleCsvExport}
                className="flex items-center gap-1.5 border border-slate-200"
              >
                <Download className="w-4 h-4 text-slate-500" />
                خروجی CSV
              </Button>

              <label className="flex items-center gap-1.5 cursor-pointer text-xs font-semibold px-3 py-2 border border-slate-200 bg-white hover:bg-slate-50 rounded-xl transition-all text-slate-700 dark:text-slate-200">
                <Upload className="w-4 h-4 text-slate-500" />
                <span>{isImporting ? 'در حال درون‌ریزی...' : 'ورودی CSV'}</span>
                <input type="file" accept=".csv" onChange={handleCsvImport} className="hidden" disabled={isImporting} />
              </label>
            </>
          )}

          <Button onClick={() => setIsAddStageOpen(true)} className="flex items-center gap-1.5">
            <Plus className="w-4 h-4" />
            افزودن ستون جدید
          </Button>
        </div>
      </div>

      {/* View Selector Tabs */}
      <div className="flex gap-2 mb-6 px-4 border-b border-slate-100 dark:border-slate-800 pb-px">
        {(isPro ? ['kanban', 'table', 'calendar', 'reports', 'webhooks'] as const : ['kanban', 'table', 'calendar'] as const).map(v => (
          <button
            key={v}
            onClick={() => setCurrentView(v)}
            className={`pb-3 px-4 text-sm font-semibold border-b-2 transition-colors ${
              currentView === v
                ? 'border-brand-500 text-brand-500'
                : 'border-transparent text-slate-400 hover:text-slate-700'
            }`}
          >
            {v === 'kanban' && 'بورد کانبان'}
            {v === 'table' && 'نمای جدول'}
            {v === 'calendar' && 'نمای تقویم'}
            {v === 'reports' && 'تحلیل و گزارشات'}
            {v === 'webhooks' && 'تنظیمات وب‌هوک'}
          </button>
        ))}
      </div>

      {/* View Render Area */}
      {currentView === 'kanban' && (
        <DndContext sensors={sensors} onDragEnd={handleDragEnd}>
          <div className="flex gap-6 overflow-x-auto pb-6 px-4 items-start h-[78vh]">
            {stages.map(stage => (
              <StageColumn
                key={stage.id}
                stage={stage}
                tasks={stage.tasks || []}
                onTaskClick={(t) => {
                  setSelectedTask(t);
                  setIsTaskDrawerOpen(true);
                }}
                onAddTask={(sid) => {
                  setAddTaskStageId(sid);
                  setIsAddTaskOpen(true);
                }}
                onDeleteStage={(id) => deleteStageMutation.mutate(id)}
                boardMembers={members}
              />
            ))}
          </div>
        </DndContext>
      )}

      {currentView === 'table' && (
        <div className="px-4 pb-6">
          <TableView
            stages={stages}
            boardMembers={members}
            onTaskClick={(t) => {
              setSelectedTask(t);
              setIsTaskDrawerOpen(true);
            }}
          />
        </div>
      )}

      {currentView === 'calendar' && (
        <div className="px-4 pb-6">
          <CalendarView
            stages={stages}
            onTaskClick={(t) => {
              setSelectedTask(t);
              setIsTaskDrawerOpen(true);
            }}
          />
        </div>
      )}

      {currentView === 'reports' && (
        <div className="px-4 pb-6">
          <ReportsView
            stages={stages}
            onBack={() => setCurrentView('kanban')}
          />
        </div>
      )}

      {currentView === 'webhooks' && (
        <div className="px-4 pb-6">
          <WebhooksSettings
            boardId={boardId}
            onBack={() => setCurrentView('kanban')}
          />
        </div>
      )}

      {/* Task Drawer */}
      <TaskDrawer
        isOpen={isTaskDrawerOpen}
        onClose={() => setIsTaskDrawerOpen(false)}
        task={selectedTask}
        boardId={boardId}
      />

      {/* Add Stage Modal */}
      <Modal
        isOpen={isAddStageOpen}
        onClose={() => setIsAddStageOpen(false)}
        title="افزودن ستون جدید"
        size="sm"
      >
        <form onSubmit={handleCreateStage} className="space-y-4" dir="rtl">
          <Input
            label="عنوان ستون"
            placeholder="مثال: تست و ارزیابی"
            value={newStageTitle}
            onChange={(e) => setNewStageTitle(e.target.value)}
            required
          />
          <div>
            <label className="block text-sm font-medium text-slate-700 dark:text-slate-350 mb-1.5">
              رنگ شناسه
            </label>
            <input
              type="color"
              value={newStageColor}
              onChange={(e) => setNewStageColor(e.target.value)}
              className="w-full h-10 border border-slate-300 dark:border-slate-800 rounded-lg cursor-pointer p-1 bg-white"
            />
          </div>
          <div className="flex justify-end gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
            <Button type="button" variant="ghost" onClick={() => setIsAddStageOpen(false)}>
              انصراف
            </Button>
            <Button type="submit" isLoading={createStageMutation.isLoading}>
              ساخت ستون
            </Button>
          </div>
        </form>
      </Modal>

      {/* Add Task Modal */}
      <Modal
        isOpen={isAddTaskOpen}
        onClose={() => setIsAddTaskOpen(false)}
        title="ایجاد تسک جدید"
        size="sm"
      >
        <form onSubmit={handleCreateTask} className="space-y-4" dir="rtl">
          <Input
            label="عنوان تسک"
            placeholder="کارهایی که باید انجام شوند..."
            value={newTaskTitle}
            onChange={(e) => setNewTaskTitle(e.target.value)}
            required
          />
          <div className="flex justify-end gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
            <Button type="button" variant="ghost" onClick={() => setIsAddTaskOpen(false)}>
              انصراف
            </Button>
            <Button type="submit" isLoading={createTaskMutation.isLoading}>
              ساخت تسک
            </Button>
          </div>
        </form>
      </Modal>

      {/* Add Board Member Modal */}
      <Modal
        isOpen={isAddMemberOpen}
        onClose={() => setIsAddMemberOpen(false)}
        title="افزودن عضو به بورد"
        size="sm"
      >
        <form onSubmit={handleAddMember} className="space-y-4" dir="rtl">
          <div>
            <label className="block text-xs font-semibold text-slate-700 dark:text-slate-350 mb-1.5">
              انتخاب کاربر از لیست کاربران وردپرس
            </label>
            <select
              value={newMemberInput}
              onChange={(e) => setNewMemberInput(e.target.value)}
              className="w-full text-xs bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2.5"
            >
              <option value="">-- انتخاب از لیست کاربران --</option>
              {Array.isArray(globalUsers) && globalUsers.map((u: any) => (
                <option key={u.id} value={u.username || u.id}>
                  {u.displayName} ({u.username || u.email})
                </option>
              ))}
            </select>
          </div>

          <Input
            label="یا وارد کردن مستقیم نام کاربری / ایمیل"
            placeholder="مثال: admin"
            value={newMemberInput}
            onChange={(e) => setNewMemberInput(e.target.value)}
            required
          />
          <div className="flex justify-end gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
            <Button type="button" variant="ghost" onClick={() => setIsAddMemberOpen(false)}>
              انصراف
            </Button>
            <Button type="submit" isLoading={addMemberMutation.isLoading}>
              افزودن عضو
            </Button>
          </div>
        </form>
      </Modal>
    </div>
  );
};
