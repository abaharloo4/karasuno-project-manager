<?php

namespace KarasunoProjectManager\App\Hooks\Handlers;

use KarasunoProjectManager\App\Models\Board;
use KarasunoProjectManager\App\Models\Meta;
use KarasunoProjectManager\App\Models\User;
use KarasunoProjectManager\App\Models\Task;
use KarasunoProjectManager\App\Services\Constant;

class KarasunoCrmIntegration
{
    public function registerCustomSection()
    {
        $key = 'karasuno_project_manager_in_fluent_crm';
        $sectionTitle = __('KarasunoProjectManager', 'karasuno-project-manager');
        FluentCrmApi('extender')->addProfileSection($key, $sectionTitle, function ($contentArr, $subscriber) {
            $contentArr['heading'] = __('Karasuno Project Manager', 'karasuno-project-manager');
            $contentArr['content_html'] = $this->prepareHtml($subscriber);

            return $contentArr;
        });
    }

    public function prepareHtml($subscriber)
    {
        $temp = Meta::query()->where('value', $subscriber->id)
                             ->where('key', Constant::BOARD_ASSOCIATED_CRM_CONTACT)
                             ->where('object_type', Constant::OBJECT_TYPE_BOARD)
                             ->pluck('object_id');

        $boards = Board::query()->whereIn('id', $temp)->get();

        $taskGroups = Task::where('crm_contact_id', $subscriber->id)->with('board')->get()->groupBy((function ($data) {
            return $data->board->title;
        }));



        $html = '';
        $html .= '<style>
                    .kpm_associated_boards_wrap {
                        background: #FFFFFF;
                        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
                        border-radius: 10px;
                        overflow: hidden;
                        margin-bottom: 30px;
                    }
                    .kpm_associated_boards_wrap .kpm_associated_board_header {
                        display: flex;
                        gap: 10px;
                        align-items: center;
                        justify-content: space-between;
                        padding: 14px 16px;
                    }
                    .kpm_associated_boards_wrap .kpm_associated_board_header h3 {
                        font-weight: 500;
                        font-size: 16px;
                        line-height: 140%;
                        color: #1F2022;
                        margin: 0;
                    }
                    .kpm_associated_boards_wrap .kpm_associated_board_header .kpm-go-to-board {
                        display: block;
                        background: #409eff;
                        color: #ffffff;
                        border-radius: 4px;
                        padding: 4px 10px;
                        font-size: 12px;
                    }
                    .kpm_associated_board_no_board{
                        background: #F6F7FA;
                        padding: 5px 15px;
                    }
                    .kpm_associated_board_all_boards{
                        padding: 15px 10px;
                        border-top: 2px solid #F6F7FA;
                    }
                    .kpm_associated_single-board{
                        height: auto;
                        padding: 5px;
                        line-height: 24px;
                        font-size: 11px;
                        white-space: normal;
                        word-break: break-all;
                        background: #e6ebf0;
                        margin-right: 10px;
                        color: #3c434a;
                    }
                    .kpm_associated_boards_wrap table {
                        width: 100%;
                        border-collapse: collapse; 
                        background: white;
                    }
                    .kpm_associated_boards_wrap table thead tr {
                        border: none;
                    }
                    .kpm_associated_boards_wrap table thead tr th {
                        border: none;
                        background: #F6F7FA;
                        font-weight: 600;
                        font-size: 12px;
                        line-height: 120%;
                        color: #60646B;
                        padding: 13px 16px;
                    }
                    .kpm_associated_boards_wrap table thead tr th:first-child {
                        text-align: left;
                    }
                    .kpm_associated_boards_wrap table tbody tr td {
                        text-align: center;
                        font-weight: 400;
                        font-size: 14px;
                        line-height: 120%;
                        color: #60646B;
                        padding: 13px 16px;
                        border-bottom: 1px solid #E5E9EF;
                    }
                    .kpm_associated_boards_wrap table tbody tr td a {
                        color: #60646B;
                        display: block;
                    }
                    .kpm_associated_boards_wrap table tbody tr td a:hover {
                        color: #3C90FF;
                    }
                    .kpm_associated_boards_wrap table tbody tr td:first-child {
                        text-align: left;
                    }
                    </style>';

        $html .= '<div class="kpm_associated_boards_wrap">';
        $html .= '<div class="kpm_associated_board_header">
                      <h3>All Boards</h3>
                  </div>';
        if (!$boards || $boards->isEmpty()) {
            $html .= '<div class="kpm_associated_board_no_board">
                          <p>No Board is associated with this contact</p>
                      </div>';
        }else{
            $html .= '<div class="kpm_associated_board_all_boards">';
            foreach ($boards as $board) {
                $html .= '<a href="'. karasuno_project_manager_page_url() .'boards/'. $board->id .'" class="kpm_associated_single-board">'. $board->title .'</a>';
            }
            $html .= '</div>';
        }

        $html .= '</div>';

        if (!$taskGroups || $taskGroups->isEmpty()) {
            $html .= '<div>
                    <p>No associated Tasks with this contact</p>
               </div>
               ';
        }

        foreach ($taskGroups as $board) {
            $html .= '<div class="kpm_associated_boards_wrap">';
            $html .= '<div class="kpm_associated_board_header">
                        <h3>' . $board[0]->board->title . '</h3>
                        <a href="' . karasuno_project_manager_page_url() . 'boards/' . $board[0]->board->id . '" class="kpm-go-to-board">
                            Go To Board
                        </a>
                    </div>';
            $html .= '<table>';
            $html .= '<thead>
					<tr>
						<th style="width: 250px;">' . __('Task Title', 'karasuno-project-manager') . '</th>
						<th style="width: 130px;">' . __('Stage', 'karasuno-project-manager') . '</th>
						<th style="width: 120px;">' . __('Start Date', 'karasuno-project-manager') . '</th>
						<th style="width: 130px;">' . __('Due Date', 'karasuno-project-manager') . '</th>
						<th style="width: 100px;">' . __('Priority', 'karasuno-project-manager') . '</th>
					</tr>
				</thead>';
            $html .= '<tbody>';
            foreach ($board as $task) {
                $start = $task->start_at ? gmdate('jS F Y h:i A', strtotime($task->start_at)) : 'n/a';
                $due = $task->due_date ? gmdate('jS F Y h:i A', strtotime($task->due_date)) : 'n/a';
                $task->url = karasuno_project_manager_page_url() . 'boards/' . $task->board_id . '/tasks/' . $task->id . '-' . substr(sanitize_title($task->title), 0, 40);
                $html .= '<tr>';
                $html .= "<td><a href=\"{$task->url}\">{$this->substring($task->title, 40)}</a></td>";
                $html .= "<td>{$task->stage->title}</td>";
                $html .= '<td>' . $start . '</td>';
                $html .= '<td>' . $due . '</td>';
                $html .= "<td>{$task->priority}</td>";

                $html .= '</tr>';
            }
            $html .= '</tbody>';
            $html .= '</table>';
            $html .= '</div>';
        }

        return $html;
    }

    public function substring($string, $length)
    {
        if (strlen($string) > $length) {
            return substr($string, 0, $length) . '...';
        }

        return $string;
    }
}
