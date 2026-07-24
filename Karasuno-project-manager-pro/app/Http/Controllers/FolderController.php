<?php

namespace KarasunoProjectManagerPro\App\Http\Controllers;

use KarasunoProjectManager\App\Http\Controllers\Controller;
use KarasunoProjectManager\Framework\Http\Request\Request;
use KarasunoProjectManagerPro\App\Models\Folder;
use KarasunoProjectManagerPro\App\Services\FolderService;
class FolderController extends Controller
{
    protected $folderService;
    public function __construct(
        FolderService $folderService
    ) {
        parent::__construct();
        $this->folderService = $folderService;
    }

    public function createFolder(Request $request)
    {
        $data = $this->validate($request->all(), [
            'title' => 'required|string|max:50',
        ]);

        try {
            $folder = $this->folderService->create($data);
            return $this->sendSuccess([
                'message' => __('Folder has been created', 'karasuno-project-manager-pro'),
                'folder'  => $folder,
            ]);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function getFolders()
    {
        try {
            $folders = $this->folderService->getFolders();
            return $this->sendSuccess([
                'folders' => $folders ?: [],
            ]);
        } catch (\Exception $e) {
            // Log error for debugging
            error_log('FolderController::getFolders Error: ' . $e->getMessage());
            error_log('Stack trace: ' . $e->getTraceAsString());
            
            return $this->sendError([
                'message' => $e->getMessage()
            ], 400);
        }
    }
    public function getFolderById(Request $request, $folder_id)
    {
        $order   = $request->getSafe('order', 'sanitize_text_field', 'created_at');
        $orderBy = $request->getSafe('orderBy', 'sanitize_text_field', 'DESC');
        $searchInput = $request->getSafe('searchInput', 'sanitize_text_field');
        $option = $request->getSafe('option', 'sanitize_text_field');

        try {
            $folder = $this->folderService->getFolderById($folder_id, ['order' => $order, 'orderBy' => $orderBy, 'searchInput' => $searchInput, 'option' => $option]);
            return $this->sendSuccess([
                'folder' => $folder,
            ], 200);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function addBoardToFolder(Request $request, $folder_id)
    {
        try {
            $boardIds = $request->getSafe('board_ids');
            $this->folderService->addBoardToFolder($folder_id, $boardIds);
            return $this->sendSuccess([
                'message' => __('Added to folder successfully!', 'karasuno-project-manager-pro'),
            ]);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function removeBoardFromFolder(Request $request, $folder_id)
    {
        $boardId = $request->getSafe('board_id');
        $folder = Folder::findOrFail($folder_id);
        $folder->boards()->detach($boardId);

        return $this->sendSuccess([
            'message' => __('Removed from folder successfully!', 'karasuno-project-manager-pro'),
        ]);
    }

    public function updateFolder(Request $request, $folder_id)
    {
        $title = $request->getSafe('title', 'sanitize_text_field');
        $folder = $this->folderService->updateFolder($folder_id, $title);
        return $this->sendSuccess([
            'message' => __('Folder updated successfully', 'karasuno-project-manager-pro'),
            'folder'  => $folder,
        ]);

    }

    public function deleteFolder($folder_id) 
    {
        $this->folderService->deleteFolder($folder_id);
        return $this->sendSuccess([
            'message' => __('Folder deleted successfully.', 'karasuno-project-manager-pro'),
        ]);
    }
}
