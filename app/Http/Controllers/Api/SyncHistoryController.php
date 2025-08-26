<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SyncHistory;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class SyncHistoryController extends Controller
{
    /**
     * Get sync history with filters
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = SyncHistory::query();

            // Apply sync_type filter (required)
            if ($request->has('sync_type') && $request->sync_type) {
                $query->bySyncType($request->sync_type);
            }

            // Apply status filter (optional)
            if ($request->has('status') && $request->status) {
                $query->byStatus($request->status);
            }

            // Apply actor filter (optional)
            if ($request->has('actor') && $request->actor) {
                $query->byActor($request->actor);
            }

            // Date range filter (optional)
            if ($request->has('date_from') && $request->date_from) {
                $query->where('created_at', '>=', $request->date_from);
            }

            if ($request->has('date_to') && $request->date_to) {
                $query->where('created_at', '<=', $request->date_to . ' 23:59:59');
            }

            // Search by product name (optional)
            if ($request->has('search') && $request->search) {
                $query->where('product_name', 'like', '%' . $request->search . '%');
            }

            // Pagination
            $perPage = $request->get('per_page', 20);
            $perPage = min($perPage, 100); // Max 100 records per page

            $syncHistory = $query->orderBy('created_at', 'desc')
                                ->paginate($perPage);

            // Transform data
            $data = $syncHistory->getCollection()->map(function ($item) {
                return [
                    'id' => $item->id,
                    'sync_type' => $item->sync_type,
                    'sync_type_formatted' => $item->formatted_sync_type,
                    'actor' => $item->actor,
                    'product_name' => $item->product_name,
                    'status' => $item->status,
                    'status_formatted' => $item->formatted_status,
                    'status_badge_class' => $item->status_badge_class,
                    'message' => $item->message,
                    'created_at' => $item->created_at->format('Y-m-d H:i:s'),
                    'updated_at' => $item->updated_at->format('Y-m-d H:i:s'),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
                'pagination' => [
                    'current_page' => $syncHistory->currentPage(),
                    'last_page' => $syncHistory->lastPage(),
                    'per_page' => $syncHistory->perPage(),
                    'total' => $syncHistory->total(),
                    'from' => $syncHistory->firstItem(),
                    'to' => $syncHistory->lastItem(),
                ],
                'filters' => [
                    'sync_types' => SyncHistory::getSyncTypeOptions(),
                    'statuses' => SyncHistory::getStatusOptions(),
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving sync history: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store new sync history record
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'sync_type' => 'required|in:odoo_to_unopim,unopim_to_odoo,unopim_to_shopify',
                'actor' => 'required|string|max:255',
                'product_name' => 'required|string|max:255',
                'status' => 'required|in:pending,running,success,failed',
                'message' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $syncHistory = SyncHistory::create($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Sync history created successfully',
                'data' => [
                    'id' => $syncHistory->id,
                    'sync_type' => $syncHistory->sync_type,
                    'sync_type_formatted' => $syncHistory->formatted_sync_type,
                    'actor' => $syncHistory->actor,
                    'product_name' => $syncHistory->product_name,
                    'status' => $syncHistory->status,
                    'status_formatted' => $syncHistory->formatted_status,
                    'message' => $syncHistory->message,
                    'created_at' => $syncHistory->created_at->format('Y-m-d H:i:s'),
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating sync history: ' . $e->getMessage()
            ], 500);
        }
    }
}
