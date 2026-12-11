const COMPENSATION_FIELDS = ['base_salary', 'bonus', 'ta_allowances', 'da_allowances', 'commission', 'overtime_pay'];

export function initSalaryDistributionForm() {
    const totalDisplay = document.querySelector('.total-compensation');
    if (!totalDisplay || !document.getElementById('base_salary')) {
        return;
    }

    const currencyPrefix = totalDisplay.closest('[data-currency-prefix]')?.dataset.currencyPrefix
        || document.querySelector('[data-salary-distribution-form]')?.dataset.currencyPrefix
        || '';

    function calculateTotal() {
        let total = 0;

        COMPENSATION_FIELDS.forEach((id) => {
            const input = document.getElementById(id);
            if (input) {
                total += parseFloat(input.value) || 0;
            }
        });

        if (totalDisplay) {
            totalDisplay.textContent = `${currencyPrefix.trim()} ${total.toFixed(2)}`;
        }
    }

    COMPENSATION_FIELDS.forEach((id) => {
        document.getElementById(id)?.addEventListener('input', calculateTotal);
    });

    calculateTotal();

    const form = document.getElementById('salary-distribution-form');
    const note = document.getElementById('contract-pay-note');
    const fillButton = document.getElementById('fill-from-contract');
    if (!form?.dataset.contractUrl) {
        return;
    }

    async function fillFromContract() {
        const employeeId = document.getElementById('employee_id')?.value;
        if (!employeeId) {
            if (note) note.textContent = 'Choose an employee first.';
            return;
        }
        const params = new URLSearchParams({
            employee_id: employeeId,
            period_start: document.getElementById('period_start')?.value || '',
            period_end: document.getElementById('period_end')?.value || '',
        });
        const response = await fetch(`${form.dataset.contractUrl}?${params.toString()}`, {
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) {
            if (note) note.textContent = 'Could not read the contract.';
            return;
        }
        const data = await response.json();
        if (!data.found) {
            if (note) note.textContent = data.message || 'No contract found.';
            return;
        }
        ['base_salary', 'ta_allowances', 'da_allowances', 'bonus', 'overtime_pay'].forEach((id) => {
            const input = document.getElementById(id);
            if (input && data[id] !== undefined) {
                input.value = Number(data[id]).toFixed(2);
            }
        });
        calculateTotal();
        if (note) {
            const pieces = (data.lines || [])
                .filter((line) => Number(line.amount) > 0)
                .map((line) => `${line.name} ${Number(line.amount).toFixed(2)}`)
                .join(' · ');
            const festival = Number(data.festival_yearly) > 0
                ? ` Festival bonus for the year is ${Number(data.festival_yearly).toFixed(2)}; add it in Bonus only in a festival month.`
                : '';
            note.textContent = `${data.message || ''} ${pieces}${festival}`.trim();
        }
    }

    fillButton?.addEventListener('click', () => {
        fillFromContract();
    });

    if (form.dataset.autofill === '1') {
        ['employee_id', 'period_start', 'period_end'].forEach((id) => {
            document.getElementById(id)?.addEventListener('change', () => {
                if (document.getElementById('employee_id')?.value) {
                    fillFromContract();
                }
            });
        });
    }
}
