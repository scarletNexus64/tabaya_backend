<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProfessionalMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ProfessionalMessageController extends Controller
{
    /**
     * Get all messages for the authenticated user
     */
    public function index(Request $request)
    {
        $messages = ProfessionalMessage::where('user_id', $request->user()->id)
            ->with(['repliedBy:id,name'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($message) {
                return [
                    'id' => $message->id,
                    'message_type' => $message->message_type,
                    'message_type_label' => $message->message_type_label,
                    'subject' => $message->subject,
                    'title' => $message->title,
                    'content' => $message->content,
                    'attachments' => $message->attachments,
                    'status' => $message->status,
                    'status_label' => $message->status_label,
                    'status_color' => $message->status_color,
                    'admin_reply' => $message->admin_reply,
                    'replied_by' => $message->repliedBy?->name,
                    'replied_at' => $message->replied_at?->format('Y-m-d H:i:s'),
                    'read_at' => $message->read_at?->format('Y-m-d H:i:s'),
                    'created_at' => $message->created_at->format('Y-m-d H:i:s'),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $messages,
        ]);
    }

    /**
     * Get a specific message
     */
    public function show(Request $request, $id)
    {
        $message = ProfessionalMessage::where('user_id', $request->user()->id)
            ->with(['repliedBy:id,name'])
            ->findOrFail($id);

        // Mark as read if not already
        $message->markAsRead();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $message->id,
                'message_type' => $message->message_type,
                'message_type_label' => $message->message_type_label,
                'subject' => $message->subject,
                'title' => $message->title,
                'content' => $message->content,
                'attachments' => $message->attachments,
                'status' => $message->status,
                'status_label' => $message->status_label,
                'status_color' => $message->status_color,
                'admin_reply' => $message->admin_reply,
                'replied_by' => $message->repliedBy?->name,
                'replied_at' => $message->replied_at?->format('Y-m-d H:i:s'),
                'read_at' => $message->read_at?->format('Y-m-d H:i:s'),
                'created_at' => $message->created_at->format('Y-m-d H:i:s'),
            ],
        ]);
    }

    /**
     * Create a new professional message
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'message_type' => 'required|in:withdrawal_request,campaign_approval,technical_support,general_inquiry,complaint,other',
            'subject' => 'required|string|max:255',
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|max:5120', // 5MB max per file
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Handle file uploads
        $uploadedFiles = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('professional-messages', 'public');
                $uploadedFiles[] = [
                    'name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'url' => Storage::url($path),
                ];
            }
        }

        $message = ProfessionalMessage::create([
            'user_id' => $request->user()->id,
            'message_type' => $request->message_type,
            'subject' => $request->subject,
            'title' => $request->title,
            'content' => $request->content,
            'attachments' => !empty($uploadedFiles) ? $uploadedFiles : null,
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Message envoyé avec succès',
            'data' => [
                'id' => $message->id,
                'message_type' => $message->message_type,
                'message_type_label' => $message->message_type_label,
                'subject' => $message->subject,
                'title' => $message->title,
                'content' => $message->content,
                'attachments' => $message->attachments,
                'status' => $message->status,
                'status_label' => $message->status_label,
                'created_at' => $message->created_at->format('Y-m-d H:i:s'),
            ],
        ], 201);
    }

    /**
     * Delete a message
     */
    public function destroy(Request $request, $id)
    {
        $message = ProfessionalMessage::where('user_id', $request->user()->id)
            ->findOrFail($id);

        // Delete attachments from storage
        if ($message->attachments) {
            foreach ($message->attachments as $attachment) {
                if (isset($attachment['path'])) {
                    Storage::disk('public')->delete($attachment['path']);
                }
            }
        }

        $message->delete();

        return response()->json([
            'success' => true,
            'message' => 'Message supprimé avec succès',
        ]);
    }

    /**
     * Get message templates/types
     */
    public function templates()
    {
        return response()->json([
            'success' => true,
            'data' => [
                [
                    'value' => 'withdrawal_request',
                    'label' => 'Demande de retrait',
                    'description' => 'Pour demander un retrait de fonds',
                    'icon' => 'wallet',
                ],
                [
                    'value' => 'campaign_approval',
                    'label' => 'Demande d\'approbation de campagne',
                    'description' => 'Pour soumettre une campagne à l\'approbation',
                    'icon' => 'clipboard-check',
                ],
                [
                    'value' => 'technical_support',
                    'label' => 'Support technique',
                    'description' => 'Pour signaler un problème technique',
                    'icon' => 'wrench',
                ],
                [
                    'value' => 'general_inquiry',
                    'label' => 'Question générale',
                    'description' => 'Pour toute question générale',
                    'icon' => 'question-mark-circle',
                ],
                [
                    'value' => 'complaint',
                    'label' => 'Réclamation',
                    'description' => 'Pour déposer une réclamation',
                    'icon' => 'exclamation-triangle',
                ],
                [
                    'value' => 'other',
                    'label' => 'Autre',
                    'description' => 'Pour tout autre sujet',
                    'icon' => 'dots-horizontal',
                ],
            ],
        ]);
    }

    /**
     * Get statistics
     */
    public function stats(Request $request)
    {
        $userId = $request->user()->id;

        return response()->json([
            'success' => true,
            'data' => [
                'total' => ProfessionalMessage::where('user_id', $userId)->count(),
                'pending' => ProfessionalMessage::where('user_id', $userId)->where('status', 'pending')->count(),
                'replied' => ProfessionalMessage::where('user_id', $userId)->where('status', 'replied')->count(),
                'closed' => ProfessionalMessage::where('user_id', $userId)->where('status', 'closed')->count(),
            ],
        ]);
    }
}
