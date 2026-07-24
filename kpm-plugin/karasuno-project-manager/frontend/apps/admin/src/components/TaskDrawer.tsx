import React, { useState, useEffect } from 'react';
import {
  useUpdateTask,
  useDeleteTask,
  useBoardMembers,
  useComments,
  useCreateComment,
  useActivityLog,
  useLicenseStatus,
  useCustomFields,
  useCreateCustomField,
  useCustomFieldValues,
  useSaveCustomFieldValues,
  useTimeLogs,
  useStartTime,
  useStopTime,
  Task
} from '@kpm/api-client';
import { Button, Drawer, Input, Textarea, Avatar, formatShamsiDate, formatShamsiDateTime } from '@kpm/ui';
import {
  Trash2,
  Users,
  CheckCircle,
  Clock,
  MessageSquare,
  History,
  FileText,
  Play,
  Square,
  Plus,
  Share2,
  Check
} from 'lucide-react';

interface TaskDrawerProps {
  isOpen: boolean;
  onClose: () => void;
  task: Task | null;
  boardId: number;
}

export const TaskDrawer: React.FC<TaskDrawerProps> = ({
  isOpen,
  onClose,
  task,
  boardId
}) => {
  const updateMutation = useUpdateTask(boardId);
  const deleteMutation = useDeleteTask(boardId);
  const { data: members } = useBoardMembers(boardId);

  // License check
  const { data: license } = useLicenseStatus();
  const isPro = !!license?.active;

  // Pro Queries
  const { data: customFields } = useCustomFields(boardId, isPro);
  const { data: customFieldVals } = useCustomFieldValues(task?.id || 0, isPro);
  const { data: timeLogs } = useTimeLogs(task?.id || 0, isPro);

  const createCustomFieldMutation = useCreateCustomField(boardId);
  const saveCustomFieldValuesMutation = useSaveCustomFieldValues(task?.id || 0);
  const startTimerMutation = useStartTime(task?.id || 0);
  const stopTimerMutation = useStopTime(task?.id || 0);

  // Comments and Activity Log Queries
  const { data: comments } = useComments(task?.id || 0);
  const createCommentMutation = useCreateComment(task?.id || 0);
  const { data: activities } = useActivityLog(boardId);

  const [title, setTitle] = useState('');
  const [description, setDescription] = useState('');
  const [priority, setPriority] = useState<'low' | 'medium' | 'high'>('medium');
  const [status, setStatus] = useState<'open' | 'closed'>('open');
  const [dueAt, setDueAt] = useState('');
  const [selectedAssignees, setSelectedAssignees] = useState<number[]>([]);
  const [newComment, setNewComment] = useState('');

  // Pro States
  const [customFieldValues, setCustomFieldValues] = useState<Record<number, string>>({});
  const [isAddingField, setIsAddingField] = useState(false);
  const [newFieldName, setNewFieldName] = useState('');
  const [newFieldType, setNewFieldType] = useState('text');
  const [copied, setCopied] = useState(false);

  const handleCopyLink = () => {
    if (!task) return;
    const url = `${window.location.origin}${window.location.pathname}${window.location.search}#board=${boardId}&task=${task.id}`;
    navigator.clipboard.writeText(url);
    setCopied(true);
    setTimeout(() => setCopied(false), 2000);
  };

  useEffect(() => {
    if (task) {
      setTitle(task.title);
      setDescription(task.description || '');
      setPriority(task.priority);
      setStatus(task.status);
      setDueAt(task.due_at ? task.due_at.substring(0, 10) : '');
      setSelectedAssignees(task.assignee_ids || []);
    }
  }, [task]);

  // Active timer live ticker state & effect
  const [activeTimerSeconds, setActiveTimerSeconds] = useState(0);

  const safeTimeLogs = Array.isArray(timeLogs) ? timeLogs : [];
  const activeTimerLog = safeTimeLogs.find(log => !log.end_time);

  useEffect(() => {
    if (!activeTimerLog || !activeTimerLog.start_time) {
      setActiveTimerSeconds(0);
      return;
    }

    const updateSeconds = () => {
      const start = new Date(activeTimerLog.start_time).getTime();
      const now = new Date().getTime();
      const diff = Math.floor((now - start) / 1000);
      setActiveTimerSeconds(Math.max(0, diff));
    };

    updateSeconds();
    const interval = setInterval(updateSeconds, 1000);
    return () => clearInterval(interval);
  }, [activeTimerLog]);

  const isTaskValid = Boolean(task && task.id > 0);

  const handleSave = async () => {
    if (!task) return;
    try {
      await updateMutation.mutateAsync({
        id: task.id,
        title,
        description,
        priority,
        status,
        due_at: dueAt || null,
        assignee_ids: selectedAssignees
      });

      if (isPro) {
        await saveCustomFieldValuesMutation.mutateAsync(customFieldValues);
      }

      onClose();
    } catch (err) {
      console.error(err);
    }
  };

  const handleDelete = async () => {
    if (!task) return;
    if (window.confirm('آیا از حذف این تسک اطمینان دارید؟')) {
      try {
        await deleteMutation.mutateAsync(task.id);
        onClose();
      } catch (err) {
        console.error(err);
      }
    }
  };

  const handleAddComment = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!newComment.trim()) return;

    try {
      await createCommentMutation.mutateAsync({ content: newComment });
      setNewComment('');
    } catch (err) {
      console.error(err);
    }
  };

  const handleAddField = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!newFieldName.trim()) return;

    try {
      await createCustomFieldMutation.mutateAsync({
        name: newFieldName,
        type: newFieldType
      });
      setNewFieldName('');
      setIsAddingField(false);
    } catch (err) {
      console.error(err);
    }
  };

  const toggleAssignee = (userId: number) => {
    setSelectedAssignees(prev =>
      prev.includes(userId)
        ? prev.filter(id => id !== userId)
        : [...prev, userId]
    );
  };

  const handleCustomFieldChange = (fieldId: number, value: string) => {
    setCustomFieldValues(prev => ({
      ...prev,
      [fieldId]: value
    }));
  };

  const priorities = [
    { value: 'low', label: 'کم' },
    { value: 'medium', label: 'متوسط' },
    { value: 'high', label: 'مهم' }
  ];

  useEffect(() => {
    if (customFieldVals) {
      setCustomFieldValues(customFieldVals);
    }
  }, [customFieldVals]);

  const safeActivities = Array.isArray(activities) ? activities : [];
  const safeCustomFields = Array.isArray(customFields) ? customFields : [];
  const safeComments = Array.isArray(comments) ? comments : [];

  const taskActivities = safeActivities.filter(a => task && Number(a.task_id) === Number(task.id));

  // Check if user has an active timer on this task
  const totalLoggedDuration = safeTimeLogs.reduce((sum, log) => sum + (log.duration || 0), 0);

  const formatDuration = (seconds: number) => {
    const hrs = Math.floor(seconds / 3600);
    const mins = Math.floor((seconds % 3600) / 60);
    const secs = seconds % 60;
    return `${hrs.toString().padStart(2, '0')}:${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
  };

  return (
    <Drawer isOpen={isOpen && isTaskValid} onClose={onClose} title="جزئیات تسک" size="lg">
      {isTaskValid && task && (
        <div className="space-y-6 text-slate-800 dark:text-slate-200" dir="rtl">
        {/* Title */}
        <Input
          label="عنوان تسک"
          value={title}
          onChange={(e) => setTitle(e.target.value)}
        />

        {/* Description */}
        <Textarea
          label="توضیحات تسک"
          rows={5}
          value={description}
          onChange={(e) => setDescription(e.target.value)}
          placeholder="شرح جزئیات کار..."
        />

        {/* Priority & Status */}
        <div className="grid grid-cols-2 gap-4">
          <div>
            <label className="block text-sm font-medium text-slate-700 dark:text-slate-350 mb-2">
              اولویت تسک
            </label>
            <div className="flex gap-2">
              {priorities.map(p => (
                <button
                  key={p.value}
                  type="button"
                  onClick={() => setPriority(p.value as any)}
                  className={`px-3 py-1.5 rounded-lg text-xs font-medium border transition-all ${
                    priority === p.value
                      ? 'bg-slate-100 dark:bg-slate-800 border-slate-400 font-bold scale-105'
                      : 'border-slate-200 dark:border-slate-800 text-slate-500'
                  }`}
                >
                  {p.label}
                </button>
              ))}
            </div>
          </div>

          <div>
            <label className="block text-sm font-medium text-slate-700 dark:text-slate-350 mb-2">
              وضعیت
            </label>
            <div className="flex gap-2">
              <button
                type="button"
                onClick={() => setStatus('open')}
                className={`flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-medium border transition-all ${
                  status === 'open'
                    ? 'bg-brand-50 text-brand-600 border-brand-300 font-bold'
                    : 'border-slate-200 dark:border-slate-800 text-slate-500'
                }`}
              >
                <Clock className="w-3.5 h-3.5" />
                در جریان
              </button>
              <button
                type="button"
                onClick={() => setStatus('closed')}
                className={`flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-medium border transition-all ${
                  status === 'closed'
                    ? 'bg-emerald-50 text-emerald-600 border-emerald-300 font-bold'
                    : 'border-slate-200 dark:border-slate-800 text-slate-500'
                }`}
              >
                <CheckCircle className="w-3.5 h-3.5" />
                کامل شده
              </button>
            </div>
          </div>
        </div>

        {/* Due Date */}
        <div>
          <Input
            type="date"
            label="تاریخ تحویل (Due Date)"
            value={dueAt}
            onChange={(e) => setDueAt(e.target.value)}
          />
          {dueAt && (
            <span className="text-xs text-brand-600 dark:text-brand-400 font-semibold block mt-1">
              تاریخ تحویل به شمسی: {formatShamsiDate(dueAt)}
            </span>
          )}
        </div>

        {/* Assignees */}
        <div>
          <label className="block text-sm font-medium text-slate-700 dark:text-slate-350 mb-2 flex items-center gap-1.5">
            <Users className="w-4 h-4 text-slate-400" />
            تیم مسئول (مسئولین تسک)
          </label>
          <div className="flex flex-wrap gap-2 max-h-48 overflow-y-auto p-1">
            {Array.isArray(members) && members.length > 0 ? (
              members.map(member => {

                const isSelected = selectedAssignees.includes(member.id);
                return (
                  <button
                    key={member.id}
                    type="button"
                    onClick={() => toggleAssignee(member.id)}
                    className={`flex items-center gap-2 px-3 py-1.5 rounded-full border text-xs font-medium transition-all ${
                      isSelected
                        ? 'bg-brand-500 border-brand-600 text-white shadow-md'
                        : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 text-slate-600 hover:bg-slate-50'
                    }`}
                  >
                    <Avatar src={member.avatar} name={member.displayName} size="xs" />
                    {member.displayName}
                  </button>
                );
              })
            ) : (
              <p className="text-xs text-slate-500">عضوی به این بورد اضافه نشده است.</p>
            )}
          </div>
        </div>

        {/* PRO FEATURE: Custom Fields */}
        {isPro && (
          <div className="border-t border-slate-100 dark:border-slate-800 pt-6">
            <div className="flex items-center justify-between mb-4">
              <h4 className="text-sm font-bold text-slate-800 dark:text-slate-200 flex items-center gap-1.5">
                <FileText className="w-4 h-4 text-slate-400" />
                فیلدهای سفارشی (Custom Fields)
              </h4>
              <button
                type="button"
                onClick={() => setIsAddingField(!isAddingField)}
                className="text-[10px] text-brand-600 font-bold hover:underline flex items-center gap-0.5"
              >
                <Plus className="w-3 h-3" />
                افزودن فیلد جدید
              </button>
            </div>

            {/* Add Field Inline Form */}
            {isAddingField && (
              <form onSubmit={handleAddField} className="flex gap-2 mb-4 bg-slate-50 dark:bg-slate-950/20 p-3 rounded-xl border border-slate-150">
                <input
                  type="text"
                  placeholder="نام فیلد (مثال: برآورد هزینه)"
                  value={newFieldName}
                  onChange={(e) => setNewFieldName(e.target.value)}
                  className="flex-1 px-3 py-1.5 text-xs bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg focus:outline-none focus:ring-1 focus:ring-brand-500"
                  required
                />
                <select
                  value={newFieldType}
                  onChange={(e) => setNewFieldType(e.target.value)}
                  className="text-xs bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg px-2 py-1.5"
                >
                  <option value="text">متن ساده</option>
                  <option value="number">عدد</option>
                  <option value="date">تاریخ</option>
                </select>
                <Button type="submit" size="sm">ایجاد</Button>
              </form>
            )}

            {/* Configured Fields List */}
            <div className="space-y-4">
              {safeCustomFields.map(field => (
                <div key={field.id} className="grid grid-cols-3 gap-2 items-center text-xs">
                  <span className="font-semibold text-slate-650 dark:text-slate-400">{field.name}:</span>
                  <div className="col-span-2">
                    {field.type === 'date' ? (
                      <input
                        type="date"
                        value={customFieldValues[field.id] || ''}
                        onChange={(e) => handleCustomFieldChange(field.id, e.target.value)}
                        className="w-full px-3 py-2 bg-slate-50 dark:bg-slate-905 border border-slate-200 dark:border-slate-800 rounded-xl focus:outline-none focus:ring-1 focus:ring-brand-500"
                      />
                    ) : (
                      <input
                        type={field.type === 'number' ? 'number' : 'text'}
                        value={customFieldValues[field.id] || ''}
                        onChange={(e) => handleCustomFieldChange(field.id, e.target.value)}
                        className="w-full px-3 py-2 bg-slate-50 dark:bg-slate-905 border border-slate-200 dark:border-slate-800 rounded-xl focus:outline-none focus:ring-1 focus:ring-brand-500"
                        placeholder="..."
                      />
                    )}
                  </div>
                </div>
              ))}
              {safeCustomFields.length === 0 && (
                <p className="text-[10px] text-slate-400 text-center py-2">هیچ فیلد سفارشی برای این بورد ثبت نشده است.</p>
              )}
            </div>
          </div>
        )}
        {/* PRO FEATURE: Time Tracking */}
        {isPro && (
          <div className="border-t border-slate-100 dark:border-slate-800 pt-6">
            <h4 className="text-sm font-bold text-slate-800 dark:text-slate-200 mb-4 flex items-center gap-1.5">
              <Clock className="w-4 h-4 text-slate-400" />
              ردیاب زمان (Time Tracking)
            </h4>

            {/* Timer Actions Widget */}
            <div className="bg-slate-50 dark:bg-slate-950/20 border border-slate-150 p-4 rounded-2xl flex items-center justify-between text-xs mb-4">
              <div>
                <span className="text-[10px] text-slate-450 block mb-0.5">کل زمان ثبت‌شده</span>
                <span className="text-sm font-black text-slate-800 dark:text-white">
                  {formatDuration(totalLoggedDuration + activeTimerSeconds)}
                </span>
              </div>

              {activeTimerLog ? (
                <div className="flex items-center gap-3">
                  <span className="flex items-center gap-1.5 text-red-500 font-bold animate-pulse">
                    <span className="w-2.5 h-2.5 bg-red-500 rounded-full" />
                    در حال ضبط ({formatDuration(activeTimerSeconds)})
                  </span>
                  <Button
                    variant="danger"
                    size="sm"
                    onClick={() => stopTimerMutation.mutate()}
                    className="flex items-center gap-1"
                  >
                    <Square className="w-3.5 h-3.5 fill-current" />
                    توقف تایمر
                  </Button>
                </div>
              ) : (
                <Button
                  size="sm"
                  onClick={() => startTimerMutation.mutate()}
                  className="flex items-center gap-1"
                >
                  <Play className="w-3.5 h-3.5 fill-current" />
                  شروع کار (Start)
                </Button>
              )}
            </div>

            {/* Timer Logs History list */}
            <div className="space-y-2 max-h-32 overflow-y-auto pr-1">
              {safeTimeLogs.map(log => (
                <div key={log.id} className="bg-slate-100/50 dark:bg-slate-900/50 p-2.5 rounded-xl border border-slate-50 text-[10px] flex items-center justify-between">
                  <div className="flex items-center gap-1.5">
                    <Avatar src={log.user?.avatar} name={log.user?.displayName} size="xs" />
                    <span className="font-semibold">{log.user?.displayName}</span>
                  </div>
                  <div className="text-slate-450">
                    {log.description ? `"${log.description}" - ` : ''}
                    {formatDuration(log.duration || 0)}
                  </div>
                </div>
              ))}
            </div>
          </div>
        )}

        {/* Comments Section */}
        <div className="border-t border-slate-100 dark:border-slate-800 pt-6">
          <h4 className="text-sm font-bold text-slate-800 dark:text-slate-200 mb-4 flex items-center gap-1.5">
            <MessageSquare className="w-4 h-4 text-slate-400" />
            گفتگو و نظرات ({safeComments.length})
          </h4>

          <form onSubmit={handleAddComment} className="flex gap-2 mb-4">
            <input
              type="text"
              placeholder="نوشتن نظر... (از @ نام‌کاربری برای منشن استفاده کنید)"
              value={newComment}
              onChange={(e) => setNewComment(e.target.value)}
              className="flex-1 px-3 py-2 text-xs bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500"
            />
            <Button type="submit" size="sm" isLoading={createCommentMutation.isLoading}>
              ارسال نظر
            </Button>
          </form>

          <div className="space-y-3 max-h-60 overflow-y-auto pr-1">
            {safeComments.map(c => (
              <div key={c.id} className="bg-slate-50 dark:bg-slate-950/30 p-3 rounded-xl border border-slate-100 dark:border-slate-850 text-xs space-y-1.5">
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-1.5">
                    <Avatar src={c.user?.avatar} name={c.user?.displayName || 'کاربر'} size="xs" />
                    <span className="font-semibold text-slate-700 dark:text-slate-350">{c.user?.displayName}</span>
                  </div>
                  <span className="text-[10px] text-slate-400">{formatShamsiDateTime(c.created_at)}</span>
                </div>
                <p className="text-slate-600 dark:text-slate-300 leading-relaxed pr-6">{c.content}</p>
              </div>
            ))}
          </div>
        </div>

        {/* Activity Log Section */}
        <div className="border-t border-slate-100 dark:border-slate-800 pt-6">
          <h4 className="text-sm font-bold text-slate-800 dark:text-slate-200 mb-4 flex items-center gap-1.5">
            <History className="w-4 h-4 text-slate-400" />
            تاریخچه تغییرات (Activity Log)
          </h4>

          <div className="space-y-3 max-h-40 overflow-y-auto pr-1 text-xs">
            {taskActivities.map(a => (
              <div key={a.id} className="flex items-start gap-2 text-slate-550 dark:text-slate-400">
                <span className="w-1.5 h-1.5 rounded-full bg-brand-500 mt-1.5 flex-shrink-0" />
                <div className="flex-1">
                  <p className="font-medium leading-relaxed">
                    <span className="font-bold text-slate-700 dark:text-slate-300">{a.user?.displayName || 'کاربر'}</span>{' '}
                    {a.details || a.action || 'تغییراتی در تسک ایجاد کرد.'}
                  </p>
                  <span className="text-[10px] text-slate-400 font-mono">{formatShamsiDateTime(a.created_at)}</span>
                </div>
              </div>
            ))}
            {taskActivities.length === 0 && (
              <p className="text-[11px] text-slate-400">هیچ رویدادی برای این تسک ثبت نشده است.</p>
            )}
          </div>
        </div>

        {/* Actions Footer */}
        <div className="flex items-center justify-between border-t border-slate-100 dark:border-slate-800 pt-6 mt-8">
          <div className="flex items-center gap-2">
            <Button
              variant="danger"
              size="sm"
              onClick={handleDelete}
              className="flex items-center gap-1.5"
              isLoading={deleteMutation.isLoading}
            >
              <Trash2 className="w-4 h-4" />
              حذف تسک
            </Button>
            <Button
              variant="ghost"
              size="sm"
              onClick={handleCopyLink}
              className="flex items-center gap-1.5 border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300"
              title="کپی لینک مستقیم تسک جهت ارسال به دیگران"
            >
              {copied ? <Check className="w-4 h-4 text-emerald-500" /> : <Share2 className="w-4 h-4 text-brand-500" />}
              <span>{copied ? 'لینک کپی شد!' : 'کپی لینک تسک'}</span>
            </Button>
          </div>

          <div className="flex gap-2">
            <Button variant="ghost" onClick={onClose}>
              انصراف
            </Button>
            <Button onClick={handleSave} isLoading={updateMutation.isLoading}>
              ذخیره تغییرات
            </Button>
          </div>
        </div>
      </div>
      )}
    </Drawer>
  );
};
