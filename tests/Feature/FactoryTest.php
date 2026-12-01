<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\ActivityLog;
use App\Models\BillOfMaterial;
use App\Models\BillOfMaterialItem;
use App\Models\CashBankAccount;
use App\Models\CashBankTransaction;
use App\Models\FixedAsset;
use App\Models\FixedAssetDepreciation;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\CompanySetting;
use App\Models\Contact;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadStage;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\LostReason;
use App\Models\Payroll;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductionOrder;
use App\Models\ProductionOrderItem;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Unit;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_factory_branch(): void
    {
        $branch = Branch::factory()->create();

        $this->assertDatabaseHas('branches', ['id' => $branch->id, 'code' => $branch->code]);
        $this->assertTrue($branch->exists);
    }

    public function test_factory_warehouse(): void
    {
        $warehouse = Warehouse::factory()->create();

        $this->assertDatabaseHas('warehouses', ['id' => $warehouse->id, 'code' => $warehouse->code]);
        $this->assertTrue($warehouse->exists);
    }

    public function test_factory_unit(): void
    {
        $unit = Unit::factory()->create();

        $this->assertDatabaseHas('units', ['id' => $unit->id, 'code' => $unit->code]);
        $this->assertTrue($unit->exists);
    }

    public function test_factory_product_category(): void
    {
        $category = ProductCategory::factory()->create();

        $this->assertDatabaseHas('product_categories', ['id' => $category->id, 'code' => $category->code]);
        $this->assertTrue($category->exists);
    }

    public function test_factory_product(): void
    {
        $product = Product::factory()->create();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'sku' => $product->sku]);
        $this->assertTrue($product->exists);
    }

    public function test_factory_contact(): void
    {
        $contact = Contact::factory()->create();

        $this->assertDatabaseHas('contacts', ['id' => $contact->id, 'code' => $contact->code]);
        $this->assertTrue($contact->exists);
    }

    public function test_factory_company_setting(): void
    {
        $setting = CompanySetting::factory()->create();

        $this->assertDatabaseHas('company_settings', ['id' => $setting->id, 'key' => $setting->key]);
        $this->assertTrue($setting->exists);
    }

    public function test_factory_activity_log(): void
    {
        $log = ActivityLog::factory()->create();

        $this->assertDatabaseHas('activity_logs', ['id' => $log->id, 'action' => $log->action]);
        $this->assertTrue($log->exists);
    }

    public function test_factory_department(): void
    {
        $department = Department::factory()->create();

        $this->assertDatabaseHas('departments', ['id' => $department->id, 'code' => $department->code]);
        $this->assertTrue($department->exists);
    }

    public function test_factory_designation(): void
    {
        $designation = Designation::factory()->create();

        $this->assertDatabaseHas('designations', ['id' => $designation->id, 'code' => $designation->code]);
        $this->assertTrue($designation->exists);
    }

    public function test_factory_employee(): void
    {
        $employee = Employee::factory()->create();

        $this->assertDatabaseHas('employees', ['id' => $employee->id, 'code' => $employee->code]);
        $this->assertTrue($employee->exists);
    }

    public function test_factory_attendance(): void
    {
        $attendance = Attendance::factory()->create();

        $this->assertDatabaseHas('attendances', ['id' => $attendance->id, 'employee_id' => $attendance->employee_id]);
        $this->assertTrue($attendance->exists);
    }

    public function test_factory_leave_type(): void
    {
        $leaveType = LeaveType::factory()->create();

        $this->assertDatabaseHas('leave_types', ['id' => $leaveType->id, 'code' => $leaveType->code]);
        $this->assertTrue($leaveType->exists);
    }

    public function test_factory_leave_request(): void
    {
        $leaveRequest = LeaveRequest::factory()->create();

        $this->assertDatabaseHas('leave_requests', ['id' => $leaveRequest->id, 'employee_id' => $leaveRequest->employee_id]);
        $this->assertTrue($leaveRequest->exists);
    }

    public function test_factory_payroll(): void
    {
        $payroll = Payroll::factory()->create();

        $this->assertDatabaseHas('payrolls', ['id' => $payroll->id, 'employee_id' => $payroll->employee_id, 'period' => $payroll->period]);
        $this->assertTrue($payroll->exists);
    }

    public function test_factory_quotation(): void
    {
        $quotation = Quotation::factory()->create();

        $this->assertDatabaseHas('quotations', ['id' => $quotation->id, 'number' => $quotation->number]);
        $this->assertTrue($quotation->exists);
    }

    public function test_factory_quotation_item(): void
    {
        $item = QuotationItem::factory()->create();

        $this->assertDatabaseHas('quotation_items', ['id' => $item->id, 'quotation_id' => $item->quotation_id, 'product_id' => $item->product_id]);
        $this->assertTrue($item->exists);
    }

    public function test_factory_sales_order(): void
    {
        $order = SalesOrder::factory()->create();

        $this->assertDatabaseHas('sales_orders', ['id' => $order->id, 'number' => $order->number]);
        $this->assertTrue($order->exists);
    }

    public function test_factory_sales_order_item(): void
    {
        $item = SalesOrderItem::factory()->create();

        $this->assertDatabaseHas('sales_order_items', ['id' => $item->id, 'sales_order_id' => $item->sales_order_id, 'product_id' => $item->product_id]);
        $this->assertTrue($item->exists);
    }

    public function test_factory_sales_invoice(): void
    {
        $invoice = SalesInvoice::factory()->create();

        $this->assertDatabaseHas('sales_invoices', ['id' => $invoice->id, 'number' => $invoice->number]);
        $this->assertTrue($invoice->exists);
    }

    public function test_factory_sales_invoice_item(): void
    {
        $item = SalesInvoiceItem::factory()->create();

        $this->assertDatabaseHas('sales_invoice_items', ['id' => $item->id, 'sales_invoice_id' => $item->sales_invoice_id, 'product_id' => $item->product_id]);
        $this->assertTrue($item->exists);
    }

    public function test_factory_sales_return(): void
    {
        $salesReturn = SalesReturn::factory()->create();

        $this->assertDatabaseHas('sales_returns', ['id' => $salesReturn->id, 'number' => $salesReturn->number]);
        $this->assertTrue($salesReturn->exists);
    }

    public function test_factory_sales_return_item(): void
    {
        $item = SalesReturnItem::factory()->create();

        $this->assertDatabaseHas('sales_return_items', ['id' => $item->id, 'sales_return_id' => $item->sales_return_id, 'product_id' => $item->product_id]);
        $this->assertTrue($item->exists);
    }

    public function test_factory_purchase_order(): void
    {
        $order = PurchaseOrder::factory()->create();

        $this->assertDatabaseHas('purchase_orders', ['id' => $order->id, 'number' => $order->number]);
        $this->assertTrue($order->exists);
    }

    public function test_factory_purchase_order_item(): void
    {
        $item = PurchaseOrderItem::factory()->create();

        $this->assertDatabaseHas('purchase_order_items', ['id' => $item->id, 'purchase_order_id' => $item->purchase_order_id, 'product_id' => $item->product_id]);
        $this->assertTrue($item->exists);
    }

    public function test_factory_goods_receipt(): void
    {
        $receipt = GoodsReceipt::factory()->create();

        $this->assertDatabaseHas('goods_receipts', ['id' => $receipt->id, 'number' => $receipt->number]);
        $this->assertTrue($receipt->exists);
    }

    public function test_factory_goods_receipt_item(): void
    {
        $item = GoodsReceiptItem::factory()->create();

        $this->assertDatabaseHas('goods_receipt_items', ['id' => $item->id, 'goods_receipt_id' => $item->goods_receipt_id, 'product_id' => $item->product_id]);
        $this->assertTrue($item->exists);
    }

    public function test_factory_purchase_invoice(): void
    {
        $invoice = PurchaseInvoice::factory()->create();

        $this->assertDatabaseHas('purchase_invoices', ['id' => $invoice->id, 'number' => $invoice->number]);
        $this->assertTrue($invoice->exists);
    }

    public function test_factory_purchase_invoice_item(): void
    {
        $item = PurchaseInvoiceItem::factory()->create();

        $this->assertDatabaseHas('purchase_invoice_items', ['id' => $item->id, 'purchase_invoice_id' => $item->purchase_invoice_id, 'product_id' => $item->product_id]);
        $this->assertTrue($item->exists);
    }

    public function test_factory_purchase_return(): void
    {
        $purchaseReturn = PurchaseReturn::factory()->create();

        $this->assertDatabaseHas('purchase_returns', ['id' => $purchaseReturn->id, 'number' => $purchaseReturn->number]);
        $this->assertTrue($purchaseReturn->exists);
    }

    public function test_factory_purchase_return_item(): void
    {
        $item = PurchaseReturnItem::factory()->create();

        $this->assertDatabaseHas('purchase_return_items', ['id' => $item->id, 'purchase_return_id' => $item->purchase_return_id, 'product_id' => $item->product_id]);
        $this->assertTrue($item->exists);
    }

    public function test_factory_stock(): void
    {
        $stock = Stock::factory()->create();

        $this->assertDatabaseHas('stocks', ['id' => $stock->id, 'product_id' => $stock->product_id, 'warehouse_id' => $stock->warehouse_id]);
        $this->assertTrue($stock->exists);
    }

    public function test_factory_stock_movement(): void
    {
        $movement = StockMovement::factory()->create();

        $this->assertDatabaseHas('stock_movements', ['id' => $movement->id, 'product_id' => $movement->product_id, 'type' => $movement->type]);
        $this->assertTrue($movement->exists);
    }

    public function test_factory_stock_transfer(): void
    {
        $transfer = StockTransfer::factory()->create();

        $this->assertDatabaseHas('stock_transfers', ['id' => $transfer->id, 'number' => $transfer->number]);
        $this->assertTrue($transfer->exists);
    }

    public function test_factory_stock_transfer_item(): void
    {
        $item = StockTransferItem::factory()->create();

        $this->assertDatabaseHas('stock_transfer_items', ['id' => $item->id, 'stock_transfer_id' => $item->stock_transfer_id, 'product_id' => $item->product_id]);
        $this->assertTrue($item->exists);
    }

    public function test_factory_stock_opname(): void
    {
        $opname = StockOpname::factory()->create();

        $this->assertDatabaseHas('stock_opnames', ['id' => $opname->id, 'number' => $opname->number]);
        $this->assertTrue($opname->exists);
    }

    public function test_factory_stock_opname_item(): void
    {
        $item = StockOpnameItem::factory()->create();

        $this->assertDatabaseHas('stock_opname_items', ['id' => $item->id, 'stock_opname_id' => $item->stock_opname_id, 'product_id' => $item->product_id]);
        $this->assertTrue($item->exists);
    }

    public function test_factory_account(): void
    {
        $account = Account::factory()->create();

        $this->assertDatabaseHas('accounts', ['id' => $account->id, 'code' => $account->code]);
        $this->assertTrue($account->exists);
    }

    public function test_factory_journal_entry(): void
    {
        $entry = JournalEntry::factory()->create();

        $this->assertDatabaseHas('journal_entries', ['id' => $entry->id, 'number' => $entry->number]);
        $this->assertTrue($entry->exists);
    }

    public function test_factory_journal_entry_line(): void
    {
        $line = JournalEntryLine::factory()->create();

        $this->assertDatabaseHas('journal_entry_lines', ['id' => $line->id, 'journal_entry_id' => $line->journal_entry_id, 'account_id' => $line->account_id]);
        $this->assertTrue($line->exists);
    }

    public function test_factory_lead_stage(): void
    {
        $stage = LeadStage::factory()->create();

        $this->assertDatabaseHas('lead_stages', ['id' => $stage->id, 'name' => $stage->name]);
        $this->assertTrue($stage->exists);
    }

    public function test_factory_lead(): void
    {
        $lead = Lead::factory()->create();

        $this->assertDatabaseHas('leads', ['id' => $lead->id, 'name' => $lead->name]);
        $this->assertTrue($lead->exists);
    }

    public function test_factory_lead_activity(): void
    {
        $activity = LeadActivity::factory()->create();

        $this->assertDatabaseHas('lead_activities', ['id' => $activity->id, 'lead_id' => $activity->lead_id, 'type' => $activity->type]);
        $this->assertTrue($activity->exists);
    }

    public function test_factory_lost_reason(): void
    {
        $reason = LostReason::factory()->create();

        $this->assertDatabaseHas('lost_reasons', ['id' => $reason->id, 'name' => $reason->name]);
        $this->assertTrue($reason->exists);
    }

    public function test_factory_cash_bank_account(): void
    {
        $rekening = CashBankAccount::factory()->create();

        $this->assertDatabaseHas('cash_bank_accounts', ['id' => $rekening->id, 'name' => $rekening->name]);
        $this->assertTrue($rekening->exists);
    }

    public function test_factory_cash_bank_transaction(): void
    {
        $transaksi = CashBankTransaction::factory()->create();

        $this->assertDatabaseHas('cash_bank_transactions', ['id' => $transaksi->id, 'cash_bank_account_id' => $transaksi->cash_bank_account_id]);
        $this->assertTrue($transaksi->exists);
    }

    public function test_factory_fixed_asset(): void
    {
        $aset = FixedAsset::factory()->create();

        $this->assertDatabaseHas('fixed_assets', ['id' => $aset->id, 'code' => $aset->code]);
        $this->assertTrue($aset->exists);
    }

    public function test_factory_fixed_asset_depreciation(): void
    {
        $penyusutan = FixedAssetDepreciation::factory()->create();

        $this->assertDatabaseHas('fixed_asset_depreciations', ['id' => $penyusutan->id, 'fixed_asset_id' => $penyusutan->fixed_asset_id]);
        $this->assertTrue($penyusutan->exists);
    }

    public function test_factory_bill_of_material(): void
    {
        $bom = BillOfMaterial::factory()->create();

        $this->assertDatabaseHas('bill_of_materials', ['id' => $bom->id, 'product_id' => $bom->product_id]);
        $this->assertTrue($bom->exists);
    }

    public function test_factory_bill_of_material_item(): void
    {
        $item = BillOfMaterialItem::factory()->create();

        $this->assertDatabaseHas('bill_of_material_items', ['id' => $item->id, 'bill_of_material_id' => $item->bill_of_material_id]);
        $this->assertTrue($item->exists);
    }

    public function test_factory_production_order(): void
    {
        $order = ProductionOrder::factory()->create();

        $this->assertDatabaseHas('production_orders', ['id' => $order->id, 'number' => $order->number]);
        $this->assertTrue($order->exists);
    }

    public function test_factory_production_order_item(): void
    {
        $item = ProductionOrderItem::factory()->create();

        $this->assertDatabaseHas('production_order_items', ['id' => $item->id, 'production_order_id' => $item->production_order_id]);
        $this->assertTrue($item->exists);
    }
}
