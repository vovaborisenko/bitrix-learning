(function() {
	'use strict';

	BX.namespace('BX.Bizproc');

	/**
	 * The lists of the page are reloaded by main.ui.grid, which replaces only its own container: the notices,
	 * the title and the head of the records are taken from the same answer here. The page answers with both
	 * lists, so when the records were sampled again the summary is drawn from their answer instead of reading
	 * the journal once more; a page of the records or a group changes neither the sample nor the summary.
	 */
	class TemplateJournal
	{
		constructor(options)
		{
			this.summaryGridId = options.summaryGridId;
			this.recordsGridId = options.recordsGridId;
			this.group = null;
			this.isSummaryOutdated = false;
		}

		init()
		{
			BX.addCustomEvent('Grid::beforeRequest', this.onBeforeRequest.bind(this));
			BX.addCustomEvent('Grid::updated', this.onGridUpdated.bind(this));
			BX.bind(document, 'click', this.onClick.bind(this));
		}

		refresh()
		{
			this.getGrid(this.recordsGridId)?.reloadTable('POST', { journal_refresh: 'Y' });
		}

		/**
		 * A reload of the summary keeps the group too, so that its row stays marked on any page of the summary.
		 */
		onBeforeRequest(gridData, eventArgs)
		{
			if (eventArgs.gridId === this.summaryGridId)
			{
				this.addGroupToUrl(gridData, eventArgs);

				return;
			}

			if (eventArgs.gridId !== this.recordsGridId)
			{
				return;
			}

			const data = eventArgs.data || {};
			this.isSummaryOutdated = data.apply_filter === 'Y' || data.journal_refresh === 'Y';
			if (this.isSummaryOutdated)
			{
				this.group = null;
			}
			else if ('journal_group' in data)
			{
				this.group = data.journal_group;
			}
			else
			{
				this.addGroupToUrl(gridData, eventArgs);
			}
		}

		addGroupToUrl(gridData, eventArgs)
		{
			if (this.group)
			{
				const url = eventArgs.url || gridData.parent.baseUrl;
				eventArgs.url = BX.util.add_url_param(url, { journal_group: this.group });
			}
		}

		onGridUpdated(grid)
		{
			if (grid.getId() !== this.recordsGridId)
			{
				return;
			}

			const answer = this.parseAnswer(grid.getData().xhr);
			const notices = answer?.getElementById('bizproc-template-journal-notices') || null;
			if (notices)
			{
				this.updateNotices(notices);
			}

			const recordsHead = answer?.getElementById('bizproc-template-journal-records-head') || null;
			if (recordsHead)
			{
				document.getElementById('bizproc-template-journal-records-head')?.replaceWith(recordsHead);
			}

			if (this.isSummaryOutdated)
			{
				this.isSummaryOutdated = false;
				this.updateSummary(answer);
			}
		}

		parseAnswer(xhr)
		{
			if (!xhr || !BX.type.isNotEmptyString(xhr.responseText))
			{
				return null;
			}

			return new DOMParser().parseFromString(xhr.responseText, 'text/html');
		}

		/**
		 * Does with the summary of the answer what BX.Main.grid.reloadTable does with an answer of its own. The
		 * summary has no action panel, sorting of columns or rows and pinned header, so their steps are left out.
		 */
		updateSummary(answer)
		{
			const grid = this.getGrid(this.summaryGridId);
			if (!grid)
			{
				return;
			}

			const container = answer?.getElementById(grid.getContainerId());
			if (!container)
			{
				grid.reloadTable('POST', {});

				return;
			}

			const data = new BX.Grid.Data(grid);
			data.response = container;

			const updater = grid.getUpdater();
			const bodyRows = data.getBodyRows();

			BX.onCustomEvent(window, 'BX.Main.Grid:onBeforeReload', [grid]);
			grid.getRows().reset();
			updater.updateContainer(data.getContainer());
			updater.updateHeadRows(data.getHeadRows());
			updater.updateBodyRows(bodyRows);
			updater.updateFootRows(data.getFootRows());
			updater.updatePagination(data.getPagination());
			updater.updateMoreButton(data.getMoreButton());
			updater.updateCounterTotal(data.getCounterTotal());

			grid.adjustEmptyTable(bodyRows);
			grid.bindOnRowEvents();
			grid.bindOnMoreButtonEvents();
			grid.bindOnClickPaginationLinks();
			grid.bindOnClickHeader();
			grid.bindOnCheckAll();
			grid.updateCounterDisplayed();
			grid.updateCounterSelected();
			grid.disableActionsPanel();
			grid.disableForAllCounter();

			BX.onCustomEvent(window, 'Grid::updated', [grid]);
		}

		updateNotices(notices)
		{
			const current = document.getElementById('bizproc-template-journal-notices');
			if (!current)
			{
				return;
			}

			current.replaceWith(notices);

			const lists = document.getElementById('bizproc-template-journal-lists');
			if (lists)
			{
				lists.hidden = notices.dataset.state !== 'READY';
			}

			const title = document.getElementById('pagetitle');
			if (title && BX.type.isNotEmptyString(notices.dataset.title))
			{
				title.textContent = notices.dataset.title;
			}
		}

		onClick(event)
		{
			const groupLink = event.target.closest('[data-journal-group]');
			if (groupLink)
			{
				event.preventDefault();
				const group = groupLink.dataset.journalGroup;
				this.markGroupRow(group === '' ? null : groupLink.closest('tr'));
				this.getGrid(this.recordsGridId)?.reloadTable('POST', { journal_group: group });

				return;
			}

			const processLink = event.target.closest('[data-journal-process]');
			if (processLink)
			{
				event.preventDefault();
				BX.SidePanel.Instance.open(processLink.href, { cacheable: false });
			}
		}

		/**
		 * The row of the group is marked at once; the bar over the records comes with their answer. "Show all"
		 * is not in a row and only takes the mark off.
		 */
		markGroupRow(row)
		{
			const container = this.getGrid(this.summaryGridId)?.getContainer();
			container?.querySelectorAll('[data-journal-selected]').forEach((selected) => {
				selected.removeAttribute('data-journal-selected');
			});

			if (row && container?.contains(row))
			{
				row.setAttribute('data-journal-selected', 'Y');
			}
		}

		getGrid(gridId)
		{
			return BX.Main.gridManager?.getInstanceById(gridId) || null;
		}
	}

	BX.Bizproc.TemplateJournal = TemplateJournal;
})();
