<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Models\PollOption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PollController extends Controller
{
    public function index(Request $request)
    {
        try {
            $viewer = $request->user('sanctum');
            $polls = $this->consulta($viewer)->latest()->orderByDesc('id')->paginate(20);
            $polls->getCollection()->transform(fn ($poll) => $this->presentar($poll));

            return response()->json(['success' => true, 'data' => $polls]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener encuestas',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /** Visibles para quien mira, con conteos en la consulta. La ruta es pública: la sesión se lee del token. */
    private function consulta($viewer)
    {
        return Poll::query()
            ->where(function ($q) use ($viewer) {
                $q->where('visibility', 'public')->orWhereNull('visibility');
                if ($viewer) {
                    $q->orWhere('user_id', $viewer->id)
                        ->orWhereIn('user_id', fn ($s) => $s->select('user_id')->from('followers')->where('follower_id', $viewer->id));
                }
            })
            ->with(['user', 'options' => fn ($q) => $q->withCount('votes')])
            ->withCount('votes')
            ->withExists(['votes as user_has_voted' => fn ($q) => $q->where('user_id', $viewer?->id ?? 0)]);
    }

    private function presentar(Poll $poll): Poll
    {
        if ($poll->user && $poll->user->imagen) {
            $poll->user->imagen_url = url('perfiles/' . $poll->user->imagen);
        }
        $total = $poll->votes_count;
        $poll->options->each(function ($option) use ($total) {
            $option->vote_count = $option->votes_count;
            $option->percentage = $total > 0 ? round(($option->votes_count / $total) * 100, 1) : 0;
            unset($option->votes_count);
        });
        $poll->user_has_voted = (bool) $poll->user_has_voted;
        $poll->is_closed = $poll->isClosed();
        $poll->time_remaining = $poll->time_remaining;

        return $poll;
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'question' => 'required|string|max:255',
                'options' => 'required|array|min:2|max:5',
                'options.*.text' => 'required|string|max:100',
                'expires_in_hours' => 'required|integer|min:1|max:72',
                'visibility' => 'nullable|in:public,followers',
                'client_uuid' => 'nullable|uuid',
            ]);

            $user = Auth::user();
            if ($request->filled('client_uuid') && ($existente = $this->consulta($user)->where('client_uuid', $request->client_uuid)->where('user_id', $user->id)->first())) {
                return response()->json(['success' => true, 'data' => $this->presentar($existente), 'message' => 'Encuesta creada exitosamente']);
            }
            $expiresAt = now()->addHours($request->expires_in_hours);

            $poll = Poll::create([
                'user_id' => $user->id,
                'question' => $request->question,
                'visibility' => $request->visibility ?? 'public',
                'expires_at' => $expiresAt,
                'client_uuid' => $request->client_uuid,
            ]);

            foreach ($request->options as $optionData) {
                PollOption::create([
                    'poll_id' => $poll->id,
                    'text' => $optionData['text'],
                ]);
            }

            $poll->load(['user', 'options']);
            if ($poll->user && $poll->user->imagen) {
                $poll->user->imagen_url = url('perfiles/' . $poll->user->imagen);
            }

            $poll->options->each(function ($option) {
                $option->vote_count = 0;
                $option->percentage = 0;
            });

            $poll->is_closed = false;
            $poll->time_remaining = $poll->time_remaining;
            $poll->user_has_voted = false;
            $poll->votes_count = 0;

            return response()->json([
                'success' => true,
                'data' => $poll,
                'message' => 'Encuesta creada exitosamente'
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al crear la encuesta',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show(Request $request, $id)
    {
        try {
            return response()->json(['success' => true, 'data' => $this->presentar($this->consulta($request->user('sanctum'))->findOrFail($id))]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Encuesta no encontrada'], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener la encuesta',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $poll = Poll::findOrFail($id);
            $user = Auth::user();

            if ($poll->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'No tienes permiso para eliminar esta encuesta'
                ], 403);
            }

            $poll->delete();

            return response()->json([
                'success' => true,
                'message' => 'Encuesta eliminada exitosamente'
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Encuesta no encontrada'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar la encuesta',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
