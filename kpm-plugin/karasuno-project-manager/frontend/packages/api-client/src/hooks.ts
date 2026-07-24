import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { request } from './client';
import { Board, Stage, Task, BoardMember } from './types';

// Boards
export const useBoards = (enabled: boolean = true) => {
  return useQuery<Board[]>(['boards'], () => request<Board[]>('/boards'), { enabled, retry: false });
};


export const useBoard = (id: number) => {
  return useQuery<Board>(
    ['boards', id],
    () => request<Board>(`/boards/${id}`),
    { enabled: !!id }
  );
};

export const useCreateBoard = () => {
  const queryClient = useQueryClient();
  return useMutation(
    (data: { title: string; description?: string; folder_id?: number }) =>
      request<Board>('/boards', {
        method: 'POST',
        body: JSON.stringify(data),
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['boards']);
      },
    }
  );
};

export const useUpdateBoard = () => {
  const queryClient = useQueryClient();
  return useMutation(
    ({ id, ...data }: { id: number; title?: string; description?: string }) =>
      request<Board>(`/boards/${id}`, {
        method: 'PUT',
        body: JSON.stringify(data),
      }),
    {
      onSuccess: (data) => {
        queryClient.invalidateQueries(['boards']);
        queryClient.invalidateQueries(['boards', data.id]);
      },
    }
  );
};

export const useDeleteBoard = () => {
  const queryClient = useQueryClient();
  return useMutation(
    (id: number) =>
      request<{ deleted: boolean }>(`/boards/${id}`, {
        method: 'DELETE',
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['boards']);
      },
    }
  );
};

// Stages
export const useCreateStage = (boardId: number) => {
  const queryClient = useQueryClient();
  return useMutation(
    (data: { title: string; color?: string; wip_limit?: number }) =>
      request<Stage>(`/boards/${boardId}/stages`, {
        method: 'POST',
        body: JSON.stringify(data),
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['boards', boardId]);
      },
    }
  );
};

export const useUpdateStage = (boardId: number) => {
  const queryClient = useQueryClient();
  return useMutation(
    ({ id, ...data }: { id: number; title?: string; color?: string; wip_limit?: number }) =>
      request<Stage>(`/stages/${id}`, {
        method: 'PATCH',
        body: JSON.stringify(data),
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['boards', boardId]);
      },
    }
  );
};

export const useDeleteStage = (boardId: number) => {
  const queryClient = useQueryClient();
  return useMutation(
    (id: number) =>
      request<{ deleted: boolean }>(`/stages/${id}`, {
        method: 'DELETE',
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['boards', boardId]);
      },
    }
  );
};

export const useReorderStages = (boardId: number) => {
  const queryClient = useQueryClient();
  return useMutation(
    (stageIds: number[]) =>
      request<{ success: boolean }>('/stages/reorder', {
        method: 'PATCH',
        body: JSON.stringify({ stage_ids: stageIds }),
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['boards', boardId]);
      },
    }
  );
};

// Tasks
export const useCreateTask = (boardId: number) => {
  const queryClient = useQueryClient();
  return useMutation(
    (data: { board_id: number; stage_id: number; title: string; priority?: string; description?: string; assignee_ids?: number[] }) =>
      request<Task>('/tasks', {
        method: 'POST',
        body: JSON.stringify(data),
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['boards', boardId]);
      },
    }
  );
};

export const useUpdateTask = (boardId: number) => {
  const queryClient = useQueryClient();
  return useMutation(
    ({ id, ...data }: { id: number; title?: string; description?: string; priority?: string; status?: string; due_at?: string | null; assignee_ids?: number[] }) =>
      request<Task>(`/tasks/${id}`, {
        method: 'PATCH',
        body: JSON.stringify(data),
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['boards', boardId]);
      },
    }
  );
};

export const useDeleteTask = (boardId: number) => {
  const queryClient = useQueryClient();
  return useMutation(
    (id: number) =>
      request<{ deleted: boolean }>(`/tasks/${id}`, {
        method: 'DELETE',
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['boards', boardId]);
      },
    }
  );
};

export const useMoveTask = (boardId: number) => {
  const queryClient = useQueryClient();
  return useMutation(
    ({ id, to_stage_id, position }: { id: number; to_stage_id: number; position: number }) =>
      request<Task>(`/tasks/${id}/move`, {
        method: 'PATCH',
        body: JSON.stringify({ to_stage_id, position }),
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['boards', boardId]);
      },
    }
  );
};

// Board Members
export const useBoardMembers = (boardId: number) => {
  return useQuery<BoardMember[]>(
    ['boards', boardId, 'members'],
    () => request<BoardMember[]>(`/boards/${boardId}/members`),
    { enabled: !!boardId }
  );
};

export const useAddBoardMember = (boardId: number) => {
  const queryClient = useQueryClient();
  return useMutation(
    (data: { username_or_email: string; role?: string }) =>
      request<BoardMember>(`/boards/${boardId}/members`, {
        method: 'POST',
        body: JSON.stringify(data),
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['boards', boardId, 'members']);
      },
    }
  );
};

export const useRemoveBoardMember = (boardId: number) => {
  const queryClient = useQueryClient();
  return useMutation(
    (userId: number) =>
      request<{ removed: boolean }>(`/boards/${boardId}/members/${userId}`, {
        method: 'DELETE',
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['boards', boardId, 'members']);
      },
    }
  );
};

export const useMyTasks = () => {
  return useQuery<Task[]>(['my-tasks'], () => request<Task[]>('/tasks/my-tasks'));
};

// Comments
export const useComments = (taskId: number) => {
  return useQuery<any[]>(
    ['tasks', taskId, 'comments'],
    () => request<any[]>(`/tasks/${taskId}/comments`),
    { enabled: !!taskId }
  );
};

export const useCreateComment = (taskId: number) => {
  const queryClient = useQueryClient();
  return useMutation(
    (data: { content: string }) =>
      request<any>(`/tasks/${taskId}/comments`, {
        method: 'POST',
        body: JSON.stringify(data),
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['tasks', taskId, 'comments']);
      },
    }
  );
};

// Activity Log
export const useActivityLog = (boardId: number) => {
  return useQuery<any[]>(
    ['boards', boardId, 'activity'],
    () => request<any[]>(`/boards/${boardId}/activity`),
    { enabled: !!boardId }
  );
};

// Licensing
export const useLicenseStatus = () => {
  return useQuery<{ active: boolean; key: string }>(['license-status'], () => request<{ active: boolean; key: string }>('/license/status'));
};

export const useActivateLicense = () => {
  const queryClient = useQueryClient();
  return useMutation(
    (key: string) =>
      request<{ active: boolean; key: string }>('/license/activate', {
        method: 'POST',
        body: JSON.stringify({ key }),
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['license-status']);
      },
    }
  );
};

// Auth Status
export const useAuthStatus = () => {
  return useQuery<{ loggedIn: boolean; isPortalUser: boolean; user?: any }>(
    ['auth-status'],
    () => request<{ loggedIn: boolean; isPortalUser: boolean; user?: any }>('/auth/me'),
    { retry: false }
  );
};

// Folders
export const useFolders = (enabled: boolean = true) => {
  return useQuery<any[]>(['folders'], () => request<any[]>('/folders'), { enabled, retry: false });
};


export const useCreateFolder = () => {
  const queryClient = useQueryClient();
  return useMutation(
    (title: string) =>
      request<any>('/folders', {
        method: 'POST',
        body: JSON.stringify({ title }),
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['folders']);
      },
    }
  );
};

// Custom Fields
export const useCustomFields = (boardId: number, enabled: boolean = true) => {
  return useQuery<any[]>(
    ['boards', boardId, 'fields'],
    () => request<any[]>(`/boards/${boardId}/fields`),
    { enabled: !!boardId && enabled }
  );
};

export const useCreateCustomField = (boardId: number) => {
  const queryClient = useQueryClient();
  return useMutation(
    (data: { name: string; type: string; options?: string }) =>
      request<any>(`/boards/${boardId}/fields`, {
        method: 'POST',
        body: JSON.stringify(data),
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['boards', boardId, 'fields']);
      },
    }
  );
};

export const useSaveCustomFieldValues = (taskId: number) => {
  return useMutation(
    (values: Record<number, string>) =>
      request<any>(`/tasks/${taskId}/field-values`, {
        method: 'POST',
        body: JSON.stringify({ values }),
      }),
    {
      onSuccess: () => {
        // Can invalidate parent board
      },
    }
  );
};

// Time Tracking
export const useTimeLogs = (taskId: number, enabled: boolean = true) => {
  return useQuery<any[]>(
    ['tasks', taskId, 'time-logs'],
    () => request<any[]>(`/tasks/${taskId}/time/logs`),
    { enabled: !!taskId && enabled }
  );
};

export const useStartTime = (taskId: number) => {
  const queryClient = useQueryClient();
  return useMutation(
    () =>
      request<any>(`/tasks/${taskId}/time/start`, {
        method: 'POST',
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['tasks', taskId, 'time-logs']);
      },
    }
  );
};

export const useStopTime = (taskId: number) => {
  const queryClient = useQueryClient();
  return useMutation(
    () =>
      request<any>(`/tasks/${taskId}/time/stop`, {
        method: 'POST',
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['tasks', taskId, 'time-logs']);
      },
    }
  );
};

export const useCustomFieldValues = (taskId: number, enabled: boolean = true) => {
  return useQuery<Record<number, string>>(
    ['tasks', taskId, 'field-values'],
    () => request<Record<number, string>>(`/tasks/${taskId}/field-values`),
    { enabled: !!taskId && enabled }
  );
};

// Webhooks
export const useWebhooks = (boardId: number, enabled: boolean = true) => {
  return useQuery<any[]>(
    ['boards', boardId, 'webhooks'],
    () => request<any[]>(`/boards/${boardId}/webhooks`),
    { enabled: !!boardId && enabled }
  );
};

export const useCreateWebhook = (boardId: number) => {
  const queryClient = useQueryClient();
  return useMutation(
    (data: { name: string; url: string; events?: string }) =>
      request<any>(`/boards/${boardId}/webhooks`, {
        method: 'POST',
        body: JSON.stringify(data),
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['boards', boardId, 'webhooks']);
      },
    }
  );
};

export const useDeleteWebhook = (boardId: number) => {
  const queryClient = useQueryClient();
  return useMutation(
    (id: number) =>
      request<{ success: boolean }>(`/webhooks/${id}`, {
        method: 'DELETE',
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['boards', boardId, 'webhooks']);
      },
    }
  );
};

// Settings
export const useSettings = () => {
  return useQuery<any>(['settings'], () => request<any>('/settings'));
};

export const useUpdateSettings = () => {
  const queryClient = useQueryClient();
  return useMutation(
    (data: any) =>
      request<{ success: boolean }>('/settings', {
        method: 'POST',
        body: JSON.stringify(data),
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['settings']);
      },
    }
  );
};

export const useTestSmtp = () => {
  return useMutation(
    (data: { to: string; smtp_host: string; smtp_port: number; smtp_username?: string; smtp_password?: string; smtp_encryption?: string; smtp_from_email?: string; smtp_from_name?: string }) =>
      request<{ success: boolean; message: string }>('/settings/test-smtp', {
        method: 'POST',
        body: JSON.stringify(data),
      })
  );
};

export const useTestStorage = () => {
  return useMutation(
    (data: { storage_type: string; s3_key?: string; s3_secret?: string; s3_region?: string; s3_bucket?: string; s3_endpoint?: string }) =>
      request<{ success: boolean; message: string }>('/settings/test-storage', {
        method: 'POST',
        body: JSON.stringify(data),
      })
  );
};

export const useMigrateData = () => {
  return useMutation(
    () =>
      request<{ success: boolean; migrated_count: number }>('/settings/migrate', {
        method: 'POST',
      })
  );
};

export const useGlobalUsers = () => {
  return useQuery<any[]>(['global-users'], () => request<any[]>('/settings/users'));
};

export const useApiKeys = () => {
  return useQuery<any[]>(['api-keys'], () => request<any[]>('/settings/keys'));
};

export const useCreateApiKey = () => {
  const queryClient = useQueryClient();
  return useMutation(
    (name: string) =>
      request<any>('/settings/keys', {
        method: 'POST',
        body: JSON.stringify({ name }),
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['api-keys']);
      },
    }
  );
};

export const useDeleteApiKey = () => {
  const queryClient = useQueryClient();
  return useMutation(
    (id: string) =>
      request<any>(`/settings/keys/${id}`, {
        method: 'DELETE',
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['api-keys']);
      },
    }
  );
};

// Portal Users
export const usePortalUsers = () => {
  return useQuery<any[]>(['portal-users'], () => request<any[]>('/settings/portal-users'));
};

export const useUpdatePortalUsers = () => {
  const queryClient = useQueryClient();
  return useMutation(
    (user_ids: number[]) =>
      request<any>('/settings/portal-users', {
        method: 'POST',
        body: JSON.stringify({ user_ids }),
      }),
    {
      onSuccess: () => {
        queryClient.invalidateQueries(['portal-users']);
      },
    }
  );
};
