<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\AgentCommand;
use App\Models\AgentDevice;
use App\Services\AgentSettingsPin;
use App\Services\ChangeAgentAssetCode;
use App\Services\CompleteAgentCommand;
use App\Services\EnrollAgentDevice;
use App\Services\PullAgentCommands;
use App\Services\RecordAgentHeartbeat;
use App\Services\SyncAgentSoftware;
use App\Services\SyncAgentSpecs;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** API สำหรับ SRU Asset Agent (Windows Service) — /api/agent/v1 */
class AgentController extends Controller
{
    public function enroll(Request $request): JsonResponse
    {
        $expectedKey = (string) config('agent.enrollment_key');

        if ($expectedKey === '' || ! hash_equals($expectedKey, (string) $request->header('X-Enrollment-Key'))) {
            return response()->json(['message' => 'Invalid enrollment key.'], 401);
        }

        $data = $request->validate([
            'asset_code' => ['required', 'string', 'max:100'],
            'hostname' => ['required', 'string', 'max:255'],
            'bios_serial' => ['nullable', 'string', 'max:255'],
            'agent_version' => ['nullable', 'string', 'max:30'],
        ]);

        try {
            ['device' => $device, 'token' => $token] = EnrollAgentDevice::enroll($data);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json([
            'device_id' => $device->id,
            'token' => $token,
            'asset_linked' => $device->asset_id !== null,
            'intervals' => config('agent.intervals'),
        ], 201);
    }

    public function heartbeat(Request $request): Response
    {
        $data = $request->validate([
            'cpu_percent' => ['nullable', 'numeric', 'between:0,100'],
            'ram_percent' => ['nullable', 'numeric', 'between:0,100'],
            'disk_free_percent' => ['nullable', 'numeric', 'between:0,100'],
            'uptime_seconds' => ['nullable', 'integer', 'min:0'],
            'logged_in_user' => ['nullable', 'string', 'max:255'],
            'session_state' => ['nullable', 'in:none,active,locked'],
            'apps' => ['nullable', 'array', 'max:150'],
            'apps.*.exe' => ['required', 'string', 'max:255'],
            'apps.*.name' => ['nullable', 'string', 'max:255'],
            'ip_addresses' => ['nullable', 'array', 'max:20'],
            'ip_addresses.*' => ['ip'],
            'agent_version' => ['nullable', 'string', 'max:30'],
        ]);

        RecordAgentHeartbeat::record($this->device($request), $data);

        return response()->noContent();
    }

    public function specs(Request $request): Response
    {
        $data = $request->validate([
            'hostname' => ['required', 'string', 'max:255'],
            'bios_serial' => ['nullable', 'string', 'max:255'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'cpu' => ['nullable', 'string', 'max:255'],
            'ram_mb' => ['nullable', 'integer', 'min:0'],
            'os_name' => ['nullable', 'string', 'max:255'],
            'os_version' => ['nullable', 'string', 'max:255'],
            'agent_version' => ['nullable', 'string', 'max:30'],
            'mac_addresses' => ['nullable', 'array', 'max:20'],
            'mac_addresses.*' => ['string', 'max:17'],
            'ip_addresses' => ['nullable', 'array', 'max:20'],
            'ip_addresses.*' => ['ip'],
            'disks' => ['nullable', 'array', 'max:20'],
            'disks.*.name' => ['required', 'string', 'max:255'],
            'disks.*.size_gb' => ['nullable', 'numeric', 'min:0'],
            'disks.*.free_gb' => ['nullable', 'numeric', 'min:0'],
            'disks.*.media_type' => ['nullable', 'string', 'max:50'],
            'monitors' => ['nullable', 'array', 'max:10'],
            'monitors.*.manufacturer' => ['nullable', 'string', 'max:255'],
            'monitors.*.model' => ['nullable', 'string', 'max:255'],
            'monitors.*.serial' => ['nullable', 'string', 'max:255'],
        ]);

        SyncAgentSpecs::sync($this->device($request), $data);

        return response()->noContent();
    }

    public function software(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['present', 'array', 'max:3000'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.version' => ['nullable', 'string', 'max:100'],
            'items.*.publisher' => ['nullable', 'string', 'max:255'],
            'items.*.install_date' => ['nullable', 'date'],
        ]);

        $count = SyncAgentSoftware::sync($this->device($request), $data['items']);

        return response()->json(['count' => $count]);
    }

    /** ดึงคำสั่ง พร้อมสถานะการผูกครุภัณฑ์และ hash ของ PIN ตั้งค่า (สำหรับไอคอน tray) */
    public function commands(Request $request): JsonResponse
    {
        $device = $this->device($request);
        $commands = PullAgentCommands::for($device);
        $device->loadMissing('asset');

        return response()->json([
            'commands' => $commands->map(fn (AgentCommand $command) => [
                'id' => $command->id,
                'type' => $command->type->value,
                'payload' => (object) ($command->payload ?? []),
            ])->values(),
            'poll_seconds' => (int) config('agent.intervals.commands'),
            'settings_pin_hash' => AgentSettingsPin::hash(),
            'device' => [
                'hostname' => $device->hostname,
                'asset_code' => $device->asset?->asset_code ?? $device->asset_code_reported,
                'asset_linked' => $device->asset_id !== null,
            ],
        ]);
    }

    public function assetCode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'asset_code' => ['required', 'string', 'max:100'],
        ]);

        try {
            $asset = ChangeAgentAssetCode::change($this->device($request), $data['asset_code']);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json([
            'asset_code' => $asset->asset_code,
            'asset_linked' => true,
        ]);
    }

    public function commandResult(Request $request, int $command): JsonResponse|Response
    {
        $data = $request->validate([
            'success' => ['required', 'boolean'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $agentCommand = $this->device($request)->commands()->findOrFail($command);

        try {
            CompleteAgentCommand::complete($agentCommand, $data['success'], $data['message'] ?? null);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->noContent();
    }

    private function device(Request $request): AgentDevice
    {
        return $request->attributes->get('agentDevice');
    }
}
