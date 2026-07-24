export interface Board {
  id: number;
  title: string;
  description: string | null;
  background: string | null;
  type: string;
  created_by: number;
  created_at: string;
  updated_at: string;
  stages?: Stage[];
  folder_id?: number | null;
}

export interface Stage {
  id: number;
  board_id: number;
  title: string;
  color: string;
  position: number;
  is_default: number;
  wip_limit: number | null;
  created_at: string;
  updated_at: string;
  tasks?: Task[];
}

export interface Task {
  id: number;
  parent_id: number | null;
  board_id: number;
  stage_id: number;
  title: string;
  slug: string;
  description: string;
  type: string;
  priority: 'low' | 'medium' | 'high';
  status: 'open' | 'closed';
  position: number;
  due_at: string | null;
  created_by: number;
  created_at: string;
  updated_at: string;
  assignee_ids?: number[];
}

export interface BoardMember {
  id: number;
  username: string;
  email: string;
  displayName: string;
  avatar: string;
  role: 'admin' | 'manager' | 'member' | 'viewer';
}
