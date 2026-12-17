<?php

namespace App\Controllers;

use App\Libraries\StockLedger;
use App\Models\AssignmentModel;
use App\Models\AssetModel;
use App\Models\UserModel;

class AssignmentController extends BaseController
{
    private const RETURN_STATUSES = ['Available', 'Under Maintenance', 'Damaged'];

    public function index()
    {
        $assignments = db_connect()->table('asset_assignments aa')
            ->select('aa.*, a.asset_tag, a.name AS asset_name, u.name AS user_name, u.email AS user_email')
            ->join('assets a', 'a.id = aa.asset_id')
            ->join('users u', 'u.id = aa.user_id')
            ->orderBy('aa.created_at', 'DESC')
            ->get()->getResultArray();

        return view('assignments/index', [
            'title' => 'Hardware assignments',
            'assignments' => $assignments,
            'assets' => (new AssetModel())->where('status', 'Available')->orderBy('asset_tag')->findAll(),
            'users' => (new UserModel())->where('is_active', 1)->orderBy('name')->findAll(),
        ]);
    }

    public function assign()
    {
        if (! $this->validate([
            'asset_id' => 'required|is_natural_no_zero',
            'user_id' => 'required|is_natural_no_zero',
            'assigned_date' => 'required|valid_date[Y-m-d\TH:i]',
            'expected_return_date' => 'permit_empty|valid_date[Y-m-d\TH:i]',
            'notes' => 'permit_empty|max_length[2000]',
        ])) {
            return redirect()->to('/assignments')->withInput()->with('error', 'Please check the assignment details.');
        }

        $recipient = (new UserModel())->where('is_active', 1)->find((int) $this->request->getPost('user_id'));
        if (! $recipient) {
            return redirect()->to('/assignments')->withInput()->with('error', 'Please choose an active user to receive the hardware.');
        }

        $db = db_connect();
        $db->transStart();
        $assetId = (int) $this->request->getPost('asset_id');
        $asset = $db->table('assets')->where('id', $assetId)->where('status', 'Available')->get()->getRowArray();
        if (! $asset) {
            $db->transRollback();
            return redirect()->to('/assignments')->with('error', 'That hardware is not available for assignment.');
        }

        $data = [
            'asset_id' => $assetId,
            'user_id' => (int) $this->request->getPost('user_id'),
            'assigned_by' => (int) session()->get('user_id'),
            'assigned_date' => str_replace('T', ' ', (string) $this->request->getPost('assigned_date')) . ':00',
            'expected_return_date' => $this->request->getPost('expected_return_date')
                ? str_replace('T', ' ', (string) $this->request->getPost('expected_return_date')) . ':00'
                : null,
            'assignment_status' => 'Assigned',
            'notes' => trim((string) $this->request->getPost('notes')) ?: null,
        ];
        // Claim the asset only if it is still Available, so two simultaneous requests
        // cannot both assign the same hardware.
        $db->table('assets')->where('id', $assetId)->where('status', 'Available')->update([
            'status' => 'Assigned',
            'assigned_to' => $this->request->getPost('user_id'),
            'updated_by' => session()->get('user_id'),
        ]);
        if ($db->affectedRows() !== 1) {
            $db->transRollback();
            return redirect()->to('/assignments')->with('error', 'This hardware item is no longer available.');
        }
        (new AssignmentModel())->insert($data);
        if (! empty($asset['product_id'])) {
            (new StockLedger($db))->record((int) $asset['product_id'], 'assigned', -1, 'Unit ' . $asset['asset_tag'] . ' assigned to ' . $recipient['name'] . '.', $assetId);
        }
        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('/assignments')->with('error', 'Assignment could not be saved.');
        }
        write_audit('ASSIGN', 'Asset', $assetId, 'Assigned asset ' . $asset['asset_tag'] . '.', null, $data);

        return redirect()->to('/assignments')->with('success', 'Hardware assigned.');
    }

    public function return(int $id)
    {
        $db = db_connect();
        $assignment = $db->table('asset_assignments')->where('id', $id)->where('assignment_status', 'Assigned')->get()->getRowArray();
        if (! $assignment) {
            return redirect()->to('/assignments')->with('error', 'Assignment not found or already returned.');
        }

        // Only hardware that passed inspection goes back into the Available pool.
        $returnStatus = (string) ($this->request->getPost('return_status') ?: 'Available');
        if (! in_array($returnStatus, self::RETURN_STATUSES, true)) {
            return redirect()->to('/assignments')->with('error', 'Please choose a valid condition for the returned hardware.');
        }

        $db->transStart();
        $db->table('asset_assignments')->where('id', $id)->update([
            'actual_return_date' => date('Y-m-d H:i:s'),
            'assignment_status' => 'Returned',
        ]);
        $db->table('assets')->where('id', $assignment['asset_id'])->update([
            'status' => $returnStatus,
            'assigned_to' => null,
            'updated_by' => session()->get('user_id'),
        ]);
        // Back in stock only if it passed inspection; otherwise it is recorded but stays unavailable.
        $unit = $db->table('assets')->select('product_id, asset_tag')->where('id', $assignment['asset_id'])->get()->getRowArray();
        if (! empty($unit['product_id'])) {
            (new StockLedger($db))->record((int) $unit['product_id'], 'returned', $returnStatus === 'Available' ? 1 : 0, 'Unit ' . $unit['asset_tag'] . ' returned from assignment and marked ' . $returnStatus . '.', (int) $assignment['asset_id']);
        }
        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('/assignments')->with('error', 'Return could not be recorded.');
        }
        write_audit('RETURN', 'Asset', (int) $assignment['asset_id'], 'Recorded hardware return (' . $returnStatus . ').', null, ['assignment_id' => $id, 'status' => $returnStatus]);

        return redirect()->to('/assignments')->with('success', 'Hardware returned and marked ' . $returnStatus . '.');
    }
}
