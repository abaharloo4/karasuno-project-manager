import React, { useState } from 'react';
import {
  useBoards,
  useCreateBoard,
  useUpdateBoard,
  useFolders,
  useCreateFolder
} from '@kpm/api-client';
import { Button, Modal, Input, Textarea, Badge, formatShamsiDate } from '@kpm/ui';
import { LayoutGrid, Plus, Calendar, ArrowRight, Folder, Edit2 } from 'lucide-react';

interface BoardListProps {
  onSelectBoard: (id: number) => void;
  onViewMyTasks?: () => void;
  onViewSettings?: () => void;
  isCreateBoardOpen?: boolean;
  setIsCreateBoardOpen?: (open: boolean) => void;
  isCreateFolderOpen?: boolean;
  setIsCreateFolderOpen?: (open: boolean) => void;
}

export const BoardList: React.FC<BoardListProps> = ({
  onSelectBoard,
  isCreateBoardOpen: externalIsModalOpen,
  setIsCreateBoardOpen: externalSetIsModalOpen,
  isCreateFolderOpen: externalIsFolderOpen,
  setIsCreateFolderOpen: externalSetIsFolderOpen,
}) => {
  const { data: boards, isLoading } = useBoards();
  const isPro = true;

  const { data: folders } = useFolders(isPro);
  const createFolderMutation = useCreateFolder();
  const createBoardMutation = useCreateBoard();
  const updateBoardMutation = useUpdateBoard();

  const [internalIsModalOpen, setInternalIsModalOpen] = useState(false);
  const [internalIsFolderModalOpen, setInternalIsFolderModalOpen] = useState(false);

  const isModalOpen = externalIsModalOpen !== undefined ? externalIsModalOpen : internalIsModalOpen;
  const setIsModalOpen = externalSetIsModalOpen || setInternalIsModalOpen;

  const isFolderModalOpen = externalIsFolderOpen !== undefined ? externalIsFolderOpen : internalIsFolderModalOpen;
  const setIsFolderModalOpen = externalSetIsFolderOpen || setInternalIsFolderModalOpen;

  const [title, setTitle] = useState('');
  const [description, setDescription] = useState('');
  const [selectedFolderId, setSelectedFolderId] = useState<number | null>(null);
  const [folderTitle, setFolderTitle] = useState('');

  // Edit Board State
  const [isEditModalOpen, setIsEditModalOpen] = useState(false);
  const [editBoardId, setEditBoardId] = useState<number | null>(null);
  const [editTitle, setEditTitle] = useState('');
  const [editDescription, setEditDescription] = useState('');

  const openEditBoardModal = (e: React.MouseEvent, board: any) => {
    e.stopPropagation();
    setEditBoardId(board.id);
    setEditTitle(board.title || '');
    setEditDescription(board.description || '');
    setIsEditModalOpen(true);
  };

  const handleUpdateBoard = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!editBoardId || !editTitle.trim()) return;

    try {
      await updateBoardMutation.mutateAsync({
        id: editBoardId,
        title: editTitle,
        description: editDescription
      });
      setIsEditModalOpen(false);
      setEditBoardId(null);
    } catch (err) {
      console.error(err);
    }
  };

  const handleCreateBoard = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!title.trim()) return;

    try {
      await createBoardMutation.mutateAsync({
        title,
        description,
        folder_id: selectedFolderId || undefined
      });
      setIsModalOpen(false);
      setTitle('');
      setDescription('');
      setSelectedFolderId(null);
    } catch (err) {
      console.error(err);
    }
  };

  const handleCreateFolder = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!folderTitle.trim()) return;

    try {
      await createFolderMutation.mutateAsync(folderTitle);
      setIsFolderModalOpen(false);
      setFolderTitle('');
    } catch (err) {
      console.error(err);
    }
  };

  const renderBoardCard = (board: any) => (
    <div
      key={board.id}
      onClick={() => onSelectBoard(board.id)}
      className="group relative bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-6 shadow-md hover:shadow-xl transition-all duration-300 cursor-pointer flex flex-col justify-between h-48 overflow-hidden hover:-translate-y-1"
    >
      <div className="absolute top-0 left-0 w-24 h-24 bg-gradient-to-br from-brand-500/10 to-transparent rounded-tl-2xl pointer-events-none group-hover:scale-110 transition-transform" />
      <div>
        <div className="flex items-start justify-between mb-3">
          <h3 className="text-base font-bold text-slate-800 dark:text-white group-hover:text-brand-500 transition-colors">
            {board.title}
          </h3>
          <div className="flex items-center gap-1.5">
            <button
              onClick={(e) => openEditBoardModal(e, board)}
              className="p-1 text-slate-400 hover:text-brand-500 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 transition"
              title="ویرایش عنوان و توضیحات بورد"
            >
              <Edit2 className="w-3.5 h-3.5" />
            </button>
            <Badge variant="brand">
              {board.type === 'kanban' ? 'کانبان' : 'ساده'}
            </Badge>
          </div>
        </div>
        <p className="text-xs text-slate-500 dark:text-slate-400 line-clamp-2 leading-relaxed">
          {board.description || 'توضیحاتی برای این بورد نوشته نشده است.'}
        </p>
      </div>

      <div className="flex items-center justify-between border-t border-slate-50 dark:border-slate-800/60 pt-4 mt-4 text-[10px] text-slate-400">
        <span className="flex items-center gap-1">
          <Calendar className="w-3.5 h-3.5" />
          {formatShamsiDate(board.created_at)}
        </span>
        <span className="flex items-center gap-1 group-hover:text-brand-500 transition-colors font-medium">
          ورود به بورد
          <ArrowRight className="w-3.5 h-3.5 transition-transform group-hover:-translate-x-1" />
        </span>
      </div>
    </div>
  );

  const safeBoards = Array.isArray(boards) ? boards : [];
  const safeFolders = Array.isArray(folders) ? folders : [];

  return (
    <div className="w-full max-w-none py-4 px-2 md:px-4 text-slate-850 dark:text-slate-100" dir="rtl">
      {/* Sub Header Title */}
      <div className="flex items-center justify-between mb-6 pb-4 border-b border-slate-100 dark:border-slate-800">
        <div>
          <h2 className="text-xl font-bold text-slate-850 dark:text-white flex items-center gap-2">
            <LayoutGrid className="w-5 h-5 text-brand-500" />
            بورد‌های پروژه‌
          </h2>
          <p className="text-xs text-slate-500 dark:text-slate-400">
            لیست بوردهای فعال برای مدیریت کارها و مراحل پروژه
          </p>
        </div>
      </div>

      {isLoading ? (
        <div className="grid grid-cols-1 md:grid-cols-3 gap-6 animate-pulse">
          {[1, 2, 3].map((n) => (
            <div key={n} className="h-44 bg-slate-100 dark:bg-slate-800 rounded-xl" />
          ))}
        </div>
      ) : safeBoards.length > 0 ? (
        <div className="space-y-8">
          {/* If Pro, group by folders */}
          {isPro && safeFolders.length > 0 ? (
            <>
              {safeFolders.map((folder: any) => {
                const folderBoards = safeBoards.filter((b) => b.folder_id === folder.id);
                return (
                  <div key={folder.id} className="space-y-4">
                    <h3 className="text-sm font-bold text-slate-800 dark:text-slate-200 flex items-center gap-2 border-b border-slate-100 dark:border-slate-800 pb-2">
                      <Folder className="w-4 h-4 text-amber-500 fill-amber-500/20" />
                      {folder.title} ({folderBoards.length})
                    </h3>
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                      {folderBoards.map(renderBoardCard)}
                      {folderBoards.length === 0 && (
                        <p className="text-xs text-slate-400 py-4 col-span-3">هیچ بوردی در این پوشه وجود ندارد.</p>
                      )}
                    </div>
                  </div>
                );
              })}

              {/* Unassigned boards */}
              {safeBoards.filter((b) => !b.folder_id).length > 0 && (
                <div className="space-y-4 pt-4">
                  <h3 className="text-sm font-bold text-slate-405 dark:text-slate-350 flex items-center gap-2 border-b border-slate-100 dark:border-slate-800 pb-2">
                    <Folder className="w-4 h-4 text-slate-400" />
                    بورد‌های بدون پوشه
                  </h3>
                  <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                    {safeBoards.filter((b) => !b.folder_id).map(renderBoardCard)}
                  </div>
                </div>
              )}
            </>
          ) : (
            /* Normal grid if not Pro or no folders configured */
            <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
              {safeBoards.map(renderBoardCard)}
            </div>
          )}
        </div>
      ) : (

        <div className="text-center py-16 border-2 border-dashed border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-slate-900/40">
          <LayoutGrid className="w-12 h-12 text-slate-300 dark:text-slate-600 mx-auto mb-4" />
          <h3 className="text-lg font-semibold text-slate-800 dark:text-white mb-2">هنوز بوردی ساخته نشده است</h3>
          <p className="text-sm text-slate-500 dark:text-slate-400 max-w-sm mx-auto mb-6">
            برای شروع، اولین بورد کاری خود را ایجاد کنید.
          </p>
          <Button onClick={() => setIsModalOpen(true)} className="flex items-center gap-1.5 mx-auto">
            <Plus className="w-4 h-4" />
            ساخت بورد جدید
          </Button>
        </div>
      )}

      {/* Create Board Modal */}
      <Modal
        isOpen={isModalOpen}
        onClose={() => setIsModalOpen(false)}
        title="ساخت بورد جدید"
        size="md"
      >
        <form onSubmit={handleCreateBoard} className="space-y-4" dir="rtl">
          <Input
            label="عنوان بورد"
            placeholder="مثال: بورد توسعه اپلیکیشن"
            value={title}
            onChange={(e) => setTitle(e.target.value)}
            required
          />
          <Textarea
            label="توضیحات بورد"
            placeholder="شرح اهداف بورد کاری..."
            value={description}
            onChange={(e) => setDescription(e.target.value)}
          />

          {isPro && folders && folders.length > 0 && (
            <div>
              <label className="block text-xs font-semibold text-slate-700 dark:text-slate-350 mb-1.5">
                قرارگیری در پوشه
              </label>
              <select
                value={selectedFolderId || ''}
                onChange={(e) => setSelectedFolderId(e.target.value ? parseInt(e.target.value, 10) : null)}
                className="w-full text-xs bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2.5"
              >
                <option value="">-- بدون پوشه --</option>
                {folders.map((f: any) => (
                  <option key={f.id} value={f.id}>
                    {f.title}
                  </option>
                ))}
              </select>
            </div>
          )}

          <div className="flex justify-end gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
            <Button type="button" variant="ghost" onClick={() => setIsModalOpen(false)}>
              انصراف
            </Button>
            <Button type="submit" isLoading={createBoardMutation.isLoading}>
              ایجاد بورد
            </Button>
          </div>
        </form>
      </Modal>

      {/* Create Folder Modal */}
      <Modal
        isOpen={isFolderModalOpen}
        onClose={() => setIsFolderModalOpen(false)}
        title="ایجاد پوشه جدید"
        size="sm"
      >
        <form onSubmit={handleCreateFolder} className="space-y-4" dir="rtl">
          <Input
            label="عنوان پوشه"
            value={folderTitle}
            onChange={(e) => setFolderTitle(e.target.value)}
            placeholder="مثلاً: پروژه‌های کلاینت ۱"
            required
          />
          <div className="flex justify-end gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
            <Button type="button" variant="ghost" onClick={() => setIsFolderModalOpen(false)}>
              انصراف
            </Button>
            <Button type="submit" isLoading={createFolderMutation.isLoading}>
              ایجاد پوشه
            </Button>
          </div>
        </form>
      </Modal>

      {/* Edit Board Modal */}
      <Modal
        isOpen={isEditModalOpen}
        onClose={() => setIsEditModalOpen(false)}
        title="ویرایش عنوان و توضیحات بورد"
        size="md"
      >
        <form onSubmit={handleUpdateBoard} className="space-y-4" dir="rtl">
          <Input
            label="عنوان بورد"
            value={editTitle}
            onChange={(e) => setEditTitle(e.target.value)}
            placeholder="عنوان بورد پروژه..."
            required
          />
          <Textarea
            label="توضیحات بورد"
            value={editDescription}
            onChange={(e) => setEditDescription(e.target.value)}
            placeholder="توضیحات این بورد..."
            rows={4}
          />
          <div className="flex justify-end gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
            <Button type="button" variant="ghost" onClick={() => setIsEditModalOpen(false)}>
              انصراف
            </Button>
            <Button type="submit" isLoading={updateBoardMutation.isLoading}>
              ذخیره تغییرات
            </Button>
          </div>
        </form>
      </Modal>
    </div>
  );
};
