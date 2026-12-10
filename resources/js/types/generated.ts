export type BillData = {
id: number,
name: string,
classification: ClassificationData,
expectedCents: number,
paidCents: number | null,
amountCents: number,
dueDate: string,
paidOn: string | null,
boletoLine: string | null,
status: BillStatus,
installment: string | null,
isRecurring: boolean,
};
export type BillStatus = 'paid' | 'pending' | 'overdue';
export type CardSpendingData = {
key: string,
paymentSourceId: number,
cardName: string,
subcategoryName: string | null,
personName: string | null,
totalCents: number,
transactionsCount: number,
status: BillStatus,
transactions: CardSpendingTransactionData[],
};
export type CardSpendingTransactionData = {
id: number,
postedOn: string,
description: string,
amountCents: number,
installment: string | null,
};
export type CardStatementData = {
id: number,
paymentSourceId: number,
cardName: string,
totalCents: number,
transactionsCount: number,
paidCents: number | null,
dueDate: string,
paidOn: string | null,
status: BillStatus,
expectedCents: number,
downPaymentCents: number | null,
splitInstallmentsCount: number | null,
splitInstallmentCents: number | null,
splitFirstMonth: string | null,
splitInterestCents: number | null,
mineCents: number,
deferredCents: number,
canSplit: boolean,
splitSubcategoryName: string | null,
thirdParties: ThirdPartyShareData[],
};
export type CategorizeTransactionsData = {
ids: number[],
subcategory_id?: number | null,
person_id?: number | null,
reimbursed_by_id?: number | null,
};
export type CategoryData = {
id: number,
name: string,
icon: CategoryIcon,
archived: boolean,
subcategories: SubcategoryData[],
};
export type CategoryIcon = 'house' | 'car' | 'gamepad-2' | 'briefcase' | 'heart' | 'shopping-cart' | 'utensils' | 'pill' | 'book-open' | 'plane' | 'paw-print' | 'gift' | 'banknote' | 'baby' | 'users-round' | 'gem' | 'house-heart' | 'tag';
export type ChartsFilterData = {
period: number,
month: string | null,
};
export type ClassificationData = {
subcategoryId: number,
subcategoryName: string,
categoryName: string,
categoryIcon: CategoryIcon,
personId: number | null,
personName: string | null,
paymentSourceId: number,
paymentSourceName: string,
paymentKind: PaymentKind,
};
export type CursorPaginatedDataCollection<TKey, TValue> = CursorPaginator<TKey, TValue>;
export type CursorPaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
path: string,
per_page: number,
next_cursor: string | null,
next_page_url: string | null,
prev_cursor: string | null,
prev_page_url: string | null,
},
};
export type CursorPaginatorInterface<TKey, TValue> = CursorPaginator<TKey, TValue>;
export type DescriptionLinkData = {
id: number,
description: string,
subcategoryId: number,
personId: number | null,
reimbursedById: number | null,
};
export type EndingInstallmentData = {
id: number,
name: string,
lastMonth: string,
installment: string,
cents: number,
};
export type ExpenseGroupData = {
key: string,
name: string,
icon: CategoryIcon | null,
bills: BillData[],
cardSpending: CardSpendingData[],
totalCents: number,
};
export type ExpensiveItemData = {
key: string,
name: string,
subcategoryName: string,
isCard: boolean,
cents: number,
};
export type ImportCardStatementData = {
payment_source_id: number,
file: File,
};
export type ImportResultData = {
imported: number,
duplicates: number,
};
export type IncomeData = {
id: number,
name: string,
expectedCents: number,
receivedCents: number | null,
amountCents: number,
expectedOn: string | null,
receivedOn: string | null,
isRecurring: boolean,
};
export type InstallmentOrigin = 'manual' | 'card' | 'invoice_split';
export type InstallmentPlanData = {
id: number,
origin: InstallmentOrigin,
name: string,
classification: ClassificationData | null,
reimbursedById: number | null,
installmentCents: number,
installmentsCount: number,
dueCount: number,
firstMonth: string,
lastMonth: string,
dueDay: number | null,
};
export type LengthAwarePaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
total: number,
current_page: number,
first_page_url: string,
from: number | null,
last_page: number,
last_page_url: string,
next_page_url: string | null,
path: string,
per_page: number,
prev_page_url: string | null,
to: number | null,
},
};
export type LengthAwarePaginatorInterface<TKey, TValue> = LengthAwarePaginator<TKey, TValue>;
export type LoanData = {
id: number,
personId: number,
description: string,
amountCents: number,
lentOn: string,
dueOn: string | null,
};
export type MonthSummaryData = {
incomeCents: number,
receivedCents: number,
expensesCents: number,
paidCents: number,
pendingCount: number,
overdueCount: number,
};
export type OpenMonthData = {
month: string,
};
export type PaginatedDataCollection<TKey, TValue> = LengthAwarePaginator<TKey, TValue>;
export type PaymentKind = 'credit_card' | 'boleto' | 'pix' | 'auto_debit' | 'cash';
export type PaymentSourceData = {
id: number,
name: string,
kind: PaymentKind,
closingDay: number | null,
dueDay: number | null,
importsStatements: boolean,
archived: boolean,
};
export type PersonData = {
id: number,
name: string,
archived: boolean,
};
export type ProjectionCellData = {
cents: number,
isEstimated: boolean,
installment: string | null,
};
export type ProjectionGroupData = {
key: string,
name: string,
icon: CategoryIcon | null,
rows: ProjectionRowData[],
totals: number[],
};
export type ProjectionMonthData = {
month: string,
isOpen: boolean,
incomeCents: number,
deferredCents: number,
expensesCents: number,
balanceCents: number,
accumulatedCents: number,
};
export type ProjectionRowData = {
key: string,
name: string,
personName: string | null,
cells: ProjectionCellData[],
};
export type ReceivableItemData = {
key: string,
name: string | null,
installment: string | null,
month: string | null,
cardName: string | null,
transactionsCount: number | null,
loan: LoanData | null,
amountCents: number,
receivedCents: number,
openCents: number,
status: ReceivableStatus,
};
export type ReceivablePersonData = {
id: number,
name: string,
openCents: number,
receivedCents: number,
items: ReceivableItemData[],
};
export type ReceivableStatus = 'received' | 'partial' | 'pending' | 'overdue' | 'expected';
export type ReceivablesSummaryData = {
month: string,
openCents: number,
debtorsCount: number,
overdueCents: number,
receivedThisMonthCents: number,
repaymentsThisMonthCount: number,
onCardsThisMonthCents: number,
};
export type RecurringBillData = {
id: number,
name: string,
classification: ClassificationData,
reimbursedById: number | null,
expectedCents: number,
dueDay: number,
startsMonth: string,
endsMonth: string | null,
isActive: boolean,
};
export type RecurringIncomeData = {
id: number,
name: string,
expectedCents: number,
dayOfMonth: number,
startsMonth: string,
endsMonth: string | null,
isActive: boolean,
};
export type ReorderData = {
ids: number[],
};
export type RepaymentData = {
id: number,
personName: string,
amountCents: number,
receivedOn: string,
};
export type SaveBillData = {
name: string,
subcategory_id: number,
person_id: number | null,
payment_source_id: number,
expected_cents: number,
due_date: string,
boleto_line: string | null,
};
export type SaveCategoryData = {
name: string,
icon: CategoryIcon,
};
export type SaveDescriptionLinkData = {
subcategory_id: number,
person_id: number | null,
reimbursed_by_id: number | null,
};
export type SaveIncomeData = {
name: string,
expected_cents: number,
expected_on: string | null,
};
export type SaveInstallmentPlanData = {
name: string,
subcategory_id: number,
person_id: number | null,
reimbursed_by_id: number | null,
payment_source_id: number,
installment_cents: number,
installments_count: number,
first_month: string,
due_day: number,
};
export type SaveLoanData = {
person_id: number,
description: string,
amount_cents: number,
lent_on: string,
due_on: string | null,
};
export type SavePaymentSourceData = {
name: string,
kind: PaymentKind,
closing_day: number | null,
due_day: number | null,
imports_statements: boolean,
};
export type SavePersonData = {
name: string,
};
export type SaveRecurringBillData = {
name: string,
subcategory_id: number,
person_id: number | null,
reimbursed_by_id: number | null,
payment_source_id: number,
expected_cents: number,
due_day: number,
starts_month: string,
ends_month: string | null,
};
export type SaveRecurringIncomeData = {
name: string,
expected_cents: number,
day_of_month: number,
starts_month: string,
ends_month: string | null,
};
export type SaveRepaymentData = {
person_id: number,
amount_cents: number,
received_on: string,
};
export type SaveSubcategoryData = {
name: string,
};
export type SavingData = {
key: string,
name: string,
categoryName: string,
currentCents: number,
averageCents: number,
};
export type SavingsData = {
historyMonthsCount: number,
items: SavingData[],
};
export type SettleData = {
amountCents: number | null,
on: string | null,
};
export type SpendingChangeData = {
key: string,
name: string,
categoryName: string | null,
currentCents: number,
previousCents: number,
};
export type SpendingComparisonData = {
previousMonth: string,
categories: SpendingChangeData[],
risingSubcategories: SpendingChangeData[],
subcategoriesByCategory: Record<string, SpendingChangeData[]>,
};
export type SpendingMonthData = {
month: string,
incomeCents: number,
expensesCents: number,
seriesCents: number[],
};
export type SpendingSeriesData = {
key: string,
name: string,
};
export type SplitCardStatementData = {
downPaymentCents: number,
installmentsCount: number,
installmentCents: number,
};
export type SubcategoryData = {
id: number,
name: string,
archived: boolean,
};
export type ThirdPartyShareData = {
personName: string,
totalCents: number,
transactionsCount: number,
};
export type TopCategoryData = {
name: string,
cents: number,
};
export type TransactionGroupData = {
key: string,
name: string,
transactionIds: number[],
dates: string[],
totalCents: number,
installment: string | null,
subcategoryId: number | null,
personId: number | null,
reimbursedById: number | null,
isCategorized: boolean,
isFromLink: boolean,
transactions: TransactionGroupData[],
};
export type UserData = {
id: number,
name: string,
email: string,
};
