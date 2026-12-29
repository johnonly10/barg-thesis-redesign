<?php

namespace App\Http\Controllers\Concerns;

/**
 * Archive, restore and permanent delete for soft-deleted records.
 */
trait ArchivesRecords
{
    /** @return class-string<Model> */
    abstract protected function archivableModel(): string;

    abstract protected function indexRoute(): string;

    abstract protected function archiveRoute(): string;

    protected function archivableLabel(): string
    {
        return class_basename($this->archivableModel());
    }

    protected function archivedMessage(): string
    {
        return $this->archivableLabel() . ' archived successfully.';
    }

    public function destroy($id)
    {
        $this->archivableModel()::findOrFail($id)->delete();

        return redirect()->route($this->indexRoute())->with('success', $this->archivedMessage());
    }

    public function restore($id)
    {
        $this->archivableModel()::onlyTrashed()->findOrFail($id)->restore();

        return redirect()->route($this->archiveRoute())
            ->with('success', $this->archivableLabel() . ' restored successfully.');
    }

    public function forceDelete($id)
    {
        $this->archivableModel()::onlyTrashed()->findOrFail($id)->forceDelete();

        return redirect()->route($this->archiveRoute())
            ->with('success', $this->archivableLabel() . ' permanently deleted.');
    }
}
